<?php
define( 'ABSPATH', __DIR__ );
class WP_Post {
	public $ID = 1;
	public $post_type = 'post';
	public $title = 'Visible title';
}
class WP_Error {}
function add_filter( ...$args ) {}
function apply_filters( $name, $value, ...$args ) { return $value; }
function get_bloginfo( $name ) { return 'name' === $name ? 'Shop' : 'Tagline'; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['meta'][ $key ] ?? ''; }
function funkycommerce_frontend_url( $path ) { return 'https://store.example/' . $path; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function home_url( $path ) { return 'https://cms.example' . $path; }
function esc_url_raw( $value ) { return $value; }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function sanitize_html_class( $value ) { return $value; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function get_the_title( $post ) { return $post->title; }
function get_post_time( ...$args ) { return '2026-01-01T10:00:00+00:00'; }
function get_post_modified_time( ...$args ) { return '2026-01-02T10:00:00+00:00'; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function funkycommerce_is_artifact_https_url( $url ) { return is_string( $url ) && str_starts_with( $url, 'https://' ); }
function funkycommerce_validate_artifact_seo( $seo ) { return true; }
function funkycommerce_public_merchant_policy() {
	return array( 'returns' => array( '@type' => 'MerchantReturnPolicy', 'applicableCountry' => array( 'PL' ) ), 'shipping' => array() );
}
require_once __DIR__ . '/../inc/artifact-renderer.php';

function expect_seo( $expected, $actual, $label ) {
	if ( $expected !== $actual ) {
		fwrite( STDERR, $label . ': expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}
$method = new ReflectionMethod( 'FunkyCommerce_Artifact_Renderer', 'seo' );
$route = array( 'kind' => 'post', 'path' => '/blog/story/', 'object' => new WP_Post(), 'canonical' => 'https://store.example/story/' );
$rendered = array(
	'state' => 'ready',
	'data' => array(
		'title' => 'Visible title',
		'excerpt' => 'Story excerpt',
		'author' => array( 'name' => 'Jane', 'uri' => 'https://store.example/author/jane/' ),
		'featuredImage' => array( 'url' => 'https://store.example/image.jpg' ),
		'terms' => array( array( 'taxonomy' => 'category', 'name' => 'News', 'uri' => 'https://store.example/category/news/' ) ),
	),
);
$GLOBALS['meta'] = array(
	'_yoast_wpseo_title' => 'Custom title',
	'_yoast_wpseo_canonical' => 'https://cms.example/story/',
	'_yoast_wpseo_meta-robots-noindex' => '1',
	'_yoast_wpseo_meta-robots-nofollow' => '1',
);
$seo = $method->invoke( null, $route, $rendered, array( 'locale' => 'en' ) );
expect_seo( 'https://store.example/blog/story/', $seo['canonicalUrl'], 'post canonical' );
expect_seo( 'noindex, nofollow', $seo['robots'], 'robots' );
expect_seo( 'Custom title', $seo['title'], 'custom title' );
$article = $seo['structuredData'][1];
expect_seo( 'Visible title', $article['headline'], 'headline' );
expect_seo( 'https://store.example/author/jane/', $article['author']['url'], 'author url' );
expect_seo( 'https://store.example/image.jpg', $article['image'], 'image' );
expect_seo( 'https://store.example/category/news/#series', $article['isPartOf']['@id'], 'category series' );
expect_seo( false, isset( $article['isPartOf']['aggregateRating'] ), 'series rating' );
$rendered['data']['author'] = null;
$GLOBALS['meta']['_yoast_wpseo_title'] = '';
$rendered['data']['terms'][0]['uri'] = '';
$rendered['data']['terms'][] = array( 'taxonomy' => 'category', 'name' => 'Other', 'uri' => 'https://store.example/category/other/' );
$seo = $method->invoke( null, $route, $rendered, array( 'locale' => 'en' ) );
expect_seo( 'Visible title | Shop', $seo['title'], 'fallback title' );
expect_seo( false, isset( $seo['structuredData'][1]['author'] ), 'missing author' );
expect_seo( false, isset( $seo['structuredData'][1]['isPartOf'] ), 'missing first category url' );
$home_route = array( 'kind' => 'home', 'path' => '/', 'object' => null, 'canonical' => 'https://store.example/' );
$home_seo = $method->invoke( null, $home_route, $rendered, array( 'locale' => 'en' ) );
expect_seo( 'Organization', $home_seo['structuredData'][1]['@type'], 'homepage organization' );
expect_seo( array( 'PL' ), $home_seo['structuredData'][1]['hasMerchantReturnPolicy']['applicableCountry'], 'homepage return countries' );
expect_seo( 2, count( $home_seo['structuredData'] ), 'one organization' );
$page = new WP_Post();
$page->post_type = 'page';
$html_method = new ReflectionMethod( 'FunkyCommerce_Artifact_Renderer', 'article_html' );
$html = $html_method->invoke( null, 'page', $page, '<h1>Editor heading</h1>', null, null, array() );
expect_seo( 1, substr_count( $html, '<h1>' ), 'page uses only its editor heading' );
expect_seo( true, str_contains( $html, '<h1>Editor heading</h1>' ), 'editor heading preserved' );
echo "Artifact content SEO tests passed.\n";
