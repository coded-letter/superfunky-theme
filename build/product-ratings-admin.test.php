<?php
define( 'ABSPATH', '/' );
$GLOBALS['woo']      = true;
$GLOBALS['allowed']  = true;
$GLOBALS['menu']     = null;
$GLOBALS['query']    = null;
$GLOBALS['summaries'] = array();

function add_action( ...$args ) {}
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return esc_html( $text ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html( $text ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url ) { return esc_html( $url ); }
function wp_kses_post( $html ) { return $html; }
function funkycommerce_has_woocommerce() { return $GLOBALS['woo']; }
function current_user_can( $cap ) { return 'manage_woocommerce' === $cap && $GLOBALS['allowed']; }
function add_submenu_page( ...$args ) { $GLOBALS['menu'] = $args; }
function wp_die( $message ) { throw new RuntimeException( $message ); }
function absint( $value ) { return abs( (int) $value ); }
function wp_unslash( $value ) { return $value; }
function get_edit_post_link( $id, $context ) { return '/edit/' . $id; }
function get_the_title( $post ) { return $post->post_title; }
function admin_url( $path ) { return '/wp-admin/' . $path; }
function add_query_arg( $key, $value = null, $url = null ) {
	if ( is_array( $key ) ) {
		return $value . '?' . http_build_query( $key );
	}
	return $url . '&' . $key . '=' . $value;
}
function paginate_links( $args ) { return 'PAGE ' . $args['current'] . '/' . $args['total']; }
function number_format_i18n( $number, $decimals = 0 ) { return number_format( $number, $decimals ); }
function funkycommerce_rating_summary( $type, $id ) {
	$GLOBALS['summaries'][] = array( $type, $id );
	if ( 43 === $id ) {
		return array( 'average' => null, 'count' => 0, 'histogram' => array( 0, 0, 0, 0, 0 ) );
	}
	return array( 'average' => 4.5, 'count' => 2, 'histogram' => array( 0, 0, 0, 1, 1 ) );
}
class WP_Query {
	public $posts;
	public $max_num_pages = 3;
	public function __construct( $args ) {
		$GLOBALS['query'] = $args;
		$this->posts = array(
			(object) array( 'ID' => 42, 'post_title' => '<Product>' ),
			(object) array( 'ID' => 43, 'post_title' => 'Unrated' ),
		);
	}
}
function check( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

require dirname( __DIR__ ) . '/inc/product-ratings-admin.php';

$GLOBALS['woo'] = false;
funkycommerce_add_product_ratings_admin_page();
check( null === $GLOBALS['menu'], 'Menu must not be registered without WooCommerce.' );
try {
	funkycommerce_render_product_ratings_admin_page();
	throw new RuntimeException( 'Rendering without WooCommerce was allowed.' );
} catch ( RuntimeException $error ) {
	check( false !== strpos( $error->getMessage(), 'WooCommerce' ), 'Expected a WooCommerce availability failure.' );
}
$GLOBALS['woo'] = true;
funkycommerce_add_product_ratings_admin_page();
check( 'woocommerce' === $GLOBALS['menu'][0] && 'manage_woocommerce' === $GLOBALS['menu'][3], 'Menu capability or parent is incorrect.' );
$GLOBALS['allowed'] = false;
try {
	funkycommerce_render_product_ratings_admin_page();
	throw new RuntimeException( 'Unauthorized rendering was allowed.' );
} catch ( RuntimeException $error ) {
	check( false !== strpos( $error->getMessage(), 'permission' ), 'Expected a permission failure.' );
}
$GLOBALS['allowed'] = true;
$_GET['paged'] = '2';
ob_start();
funkycommerce_render_product_ratings_admin_page();
$html = ob_get_clean();
check( 2 === $GLOBALS['query']['paged'] && 'publish' === $GLOBALS['query']['post_status'], 'Pagination or product visibility is incorrect.' );
check( array( array( 'product', 42 ), array( 'product', 43 ) ) === $GLOBALS['summaries'], 'Storefront rating summary was not used.' );
check( false !== strpos( $html, '&lt;Product&gt;' ) && false === strpos( $html, '<Product>' ), 'Product title was not escaped.' );
check( false !== strpos( $html, '4.5 / 5' ) && false !== strpos( $html, '0 / 0 / 0 / 1 / 1' ), 'Rating summary was not shown.' );
check( false !== strpos( $html, 'Unrated' ) && false !== strpos( $html, '—' ), 'An unrated product was not shown correctly.' );
check( false !== strpos( $html, 'PAGE 2/3' ) && false !== strpos( $html, 'comment_type=review' ), 'Pagination or review link was not shown.' );
echo "Product ratings admin tests passed.\n";
