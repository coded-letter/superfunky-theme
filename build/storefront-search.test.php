<?php
define( 'ABSPATH', __DIR__ . '/' );

function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function __( $text, $domain = null ) { return $text; }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_key( $value ) { return strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', $value ) ); }
function sanitize_title( $value ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $value ) ), '-' ); }
function wp_parse_url( $url, $component ) { return parse_url( $url, $component ); }
function untrailingslashit( $value ) { return rtrim( $value, '/' ); }
function wp_make_link_relative( $value ) { return parse_url( $value, PHP_URL_PATH ); }
function post_type_exists( $type ) { return true; }
function is_post_type_viewable( $type ) { return true; }
function rest_ensure_response( $value ) { return $value; }
function get_permalink( $post ) { return 'https://cms.test/' . ( 'product' === $post->post_type ? 'sklep/' : '' ) . $post->post_name . '/'; }
function get_post_meta( $id, $key, $single ) { return 3 === $id ? 99 : 0; }
function get_userdata( $id ) { return (object) array( 'roles' => 99 === (int) $id ? array( 'creator' ) : array( 'administrator' ) ); }
function funkycommerce_is_community_profile_public( $id ) { return 99 !== (int) $id; }
function funkycommerce_visible_community_user_ids() { return array( 1 ); }
function wc_get_product_visibility_term_ids() { return array( 'exclude-from-search' => 77 ); }
class WP_Error {
	public $code;
	public function __construct( $code, $message, $data ) { $this->code = $code; }
}
class WP_REST_Request {
	private $params;
	public function __construct( $params ) { $this->params = $params; }
	public function get_param( $name ) { return $this->params[ $name ] ?? ''; }
}
class WP_Post {
	public $ID;
	public $post_type;
	public $post_status = 'publish';
	public $post_password = '';
	public $post_author = 1;
	public $post_title;
	public $post_name;
	public $post_content = '';
	public function __construct( $id, $type, $title, $slug ) {
		$this->ID = $id;
		$this->post_type = $type;
		$this->post_title = $title;
		$this->post_name = $slug;
	}
}
class Search_Test_Db {
	public $posts = 'wp_posts';
	public function esc_like( $value ) { return addcslashes( $value, '_%\\' ); }
	public function prepare( $sql, ...$args ) {
		foreach ( $args as $arg ) {
			$sql = preg_replace( '/%s/', "'" . str_replace( "'", "''", $arg ) . "'", $sql, 1 );
		}
		return $sql;
	}
}
class WP_Query {
	public $posts = array();
	public $args;
	public function __construct( $args ) {
		global $search_test_args, $search_test_posts;
		$this->args = $args;
		$search_test_args[] = $args;
		$this->posts = array_values( array_filter( $search_test_posts, static function( $post ) use ( $args ) {
			return $post->post_type === $args['post_type']
				&& ( false !== stripos( $post->post_title, $args['s'] ) || false !== stripos( $post->post_name, sanitize_title( $args['s'] ) ) );
		} ) );
	}
	public function get( $key ) { return $this->args[ $key ] ?? null; }
}
$wpdb = new Search_Test_Db();
require dirname( __DIR__ ) . '/inc/storefront-search.php';
function search_test_assert( $value, $message ) {
	if ( ! $value ) {
		fwrite( STDERR, $message . "\n" );
		exit( 1 );
	}
}
$public_product = new WP_Post( 1, 'product', 'Olive Oil', 'olive-oil' );
$private_post = new WP_Post( 2, 'post', 'Oil story', 'oil-story' );
$private_post->post_author = 99;
$private_product = new WP_Post( 3, 'product', 'Private Oil', 'private-oil' );
$protected = new WP_Post( 4, 'page', 'Oil page', 'oil-page' );
$protected->post_password = 'secret';
$draft = new WP_Post( 5, 'post', 'Oil draft', 'oil-draft' );
$draft->post_status = 'draft';
$page = new WP_Post( 6, 'page', 'Oil page', 'public-oil' );
$private_community = new WP_Post( 7, 'community_post', 'Oil community', 'oil-community' );
$private_community->post_author = 99;
$body_only = new WP_Post( 8, 'post', 'Unrelated title', 'unrelated-title' );
$body_only->post_content = 'Oil appears only in the body.';
$search_test_posts = array( $public_product, $private_post, $private_product, $protected, $draft, $page, $private_community, $body_only );
$search_test_args = array();
$result = funkycommerce_storefront_title_search( new WP_REST_Request( array( 'search' => 'oil', 'language' => 'PL', 'scope' => 'all' ) ) );
search_test_assert( 1 === count( $result['products']['nodes'] ) && '/sklep/olive-oil/' === $result['products']['nodes'][0]['uri'], 'Public product and custom permalink should be returned.' );
search_test_assert( empty( $result['posts']['nodes'] ) && 1 === count( $result['pages']['nodes'] ) && empty( $result['communityPosts']['nodes'] ), 'Private, protected, or unpublished results must not leak.' );
search_test_assert( 4 === count( $search_test_args ) && 'pl' === $search_test_args[0]['lang'] && 30 === $search_test_args[0]['posts_per_page'], 'Search must be bounded and language-aware.' );
search_test_assert( array( 'date' => 'DESC', 'ID' => 'DESC' ) === $search_test_args[0]['orderby'], 'Search must avoid WordPress relevance ordering, which may inspect post bodies.' );
search_test_assert( 77 === $search_test_args[0]['tax_query'][0]['terms'][0], 'Products excluded from search must be excluded in the query.' );
$sql = funkycommerce_storefront_search_sql( 'old', new WP_Query( array( 'post_type' => 'post', 's' => 'oil', 'funkycommerce_title_search' => 'oil' ) ) );
search_test_assert( false !== strpos( $sql, 'post_title LIKE' ) && false !== strpos( $sql, 'post_name LIKE' ) && false === strpos( $sql, 'post_content' ), 'SQL must search title and slug, not post bodies.' );
$url_sql = funkycommerce_storefront_search_sql( 'old', new WP_Query( array( 'post_type' => 'product', 's' => 'oil', 'funkycommerce_title_search' => 'https://store.test/sklep/olive-oil/' ) ) );
search_test_assert( false !== strpos( $url_sql, '%olive-oil%' ) && false === strpos( $url_sql, 'post_content' ), 'A complete product URL must search its permalink slug.' );
$ordinary = new WP_Query( array( 'post_type' => 'post', 's' => 'oil' ) );
search_test_assert( 'original' === funkycommerce_storefront_search_sql( 'original', $ordinary ), 'Ordinary WordPress searches must not be changed.' );
search_test_assert( funkycommerce_storefront_title_search( new WP_REST_Request( array( 'search' => 'x' ) ) ) instanceof WP_Error, 'Short searches must be rejected.' );
$blog = funkycommerce_storefront_title_search( new WP_REST_Request( array( 'search' => 'oil', 'scope' => 'blog' ) ) );
search_test_assert( ! isset( $blog['products'] ) && ! isset( $blog['communityPosts'] ), 'Blog scope must omit commerce and community results.' );
echo "Storefront title search tests passed.\n";
