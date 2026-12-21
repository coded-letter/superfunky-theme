<?php
define( 'ABSPATH', __DIR__ );
function get_the_title( $post ) { return $post->title; }
function has_excerpt( $post ) { return true; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function funkycommerce_base_currency() { return 'EUR'; }
function funkycommerce_public_merchant_policy() { return array( 'returns' => null, 'shipping' => array( array( '@type' => 'OfferShippingDetails', 'shippingRate' => array( 'currency' => 'PLN' ) ), array( '@type' => 'OfferShippingDetails', 'shippingRate' => array( 'currency' => 'EUR' ) ) ) ); }
function add_filter( ...$args ) {}
require_once __DIR__ . '/../inc/artifact-renderer.php';

function expect_value( $expected, $actual, $label ) {
	if ( $expected !== $actual ) {
		fwrite( STDERR, $label . ': expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

$post = (object) array( 'title' => 'Product', 'post_excerpt' => 'Description' );
$method = new ReflectionMethod( 'FunkyCommerce_Artifact_Renderer', 'product_structured_data' );
$canonical = 'https://store.example/product/example/';
$base = array(
	'productType' => 'variable',
	'price' => '10',
	'currency' => 'PLN',
	'inStock' => true,
	'stockStatus' => 'onbackorder',
	'featuredImage' => array( 'url' => 'https://store.example/main.jpg' ),
	'galleryImages' => array(
		array( 'url' => 'https://store.example/main.jpg' ),
		array( 'url' => 'https://store.example/gallery.jpg' ),
	),
	'terms' => array( array( 'taxonomy' => 'product_brand', 'name' => 'Acme' ) ),
	'averageRating' => '4.5',
	'reviewCount' => 3,
	'variations' => array( array( 'price' => '10' ), array( 'price' => '25' ), array( 'price' => '' ) ),
);
$schema = $method->invoke( null, $post, $base, $canonical );
expect_value( 'AggregateOffer', $schema['offers']['@type'], 'variable type' );
expect_value( 10.0, $schema['offers']['lowPrice'], 'low price' );
expect_value( 25.0, $schema['offers']['highPrice'], 'high price' );
expect_value( 2, $schema['offers']['offerCount'], 'offer count' );
expect_value( 'https://schema.org/BackOrder', $schema['offers']['availability'], 'backorder' );
expect_value( array( 'https://store.example/main.jpg', 'https://store.example/gallery.jpg' ), $schema['image'], 'images' );
expect_value( 'Acme', $schema['brand']['name'], 'brand' );
expect_value( $canonical, $schema['productID'], 'missing SKU identifier' );
expect_value( false, isset( $schema['sku'] ), 'missing SKU property' );
expect_value( 4.5, $schema['aggregateRating']['ratingValue'], 'rating' );

$simple = array_merge( $base, array( 'productType' => 'simple', 'price' => '15', 'stockStatus' => 'outofstock', 'inStock' => false, 'sku' => 'SKU-1' ) );
$schema = $method->invoke( null, $post, $simple, $canonical );
expect_value( 'Offer', $schema['offers']['@type'], 'simple type' );
expect_value( 15.0, $schema['offers']['price'], 'simple price' );
expect_value( 'SKU-1', $schema['productID'], 'SKU identifier' );
expect_value( 'https://schema.org/OutOfStock', $schema['offers']['availability'], 'out of stock' );
$physical = array_merge( $simple, array( 'requiresShipping' => true ) );
$schema = $method->invoke( null, $post, $physical, $canonical );
expect_value( 'OfferShippingDetails', $schema['offers']['shippingDetails'][0]['@type'], 'physical shipping' );
expect_value( 1, count( $schema['offers']['shippingDetails'] ), 'matching currency only' );
expect_value( 'PLN', $schema['offers']['shippingDetails'][0]['shippingRate']['currency'], 'offer currency' );
$schema = $method->invoke( null, $post, array_merge( $physical, array( 'currency' => 'USD' ) ), $canonical );
expect_value( false, isset( $schema['offers']['shippingDetails'] ), 'no matching shipping currency' );
foreach ( array(
	array_merge( $simple, array( 'requiresShipping' => false ) ),
	array_merge( $base, array( 'requiresShipping' => true ) ),
	array_merge( $simple, array( 'productType' => 'external', 'requiresShipping' => true ) ),
) as $ineligible ) {
	$schema = $method->invoke( null, $post, $ineligible, $canonical );
	expect_value( false, isset( $schema['offers']['shippingDetails'] ), 'ineligible shipping' );
}

$missing = array_merge( $base, array( 'price' => '', 'variations' => array(), 'averageRating' => '0', 'reviewCount' => 0 ) );
$schema = $method->invoke( null, $post, $missing, $canonical );
expect_value( false, isset( $schema['offers'] ), 'missing price' );
expect_value( false, isset( $schema['aggregateRating'] ), 'missing rating' );
$invalid = array_merge( $missing, array( 'price' => '0', 'variations' => array( array( 'price' => 'invalid' ) ) ) );
$schema = $method->invoke( null, $post, $invalid, $canonical );
expect_value( false, isset( $schema['offers'] ), 'zero and invalid prices' );
$same_price = array_merge( $base, array( 'price' => '', 'variations' => array( array( 'price' => '12' ), array( 'price' => '12' ) ) ) );
$schema = $method->invoke( null, $post, $same_price, $canonical );
expect_value( 'Offer', $schema['offers']['@type'], 'equal variation prices' );
expect_value( 12.0, $schema['offers']['price'], 'variation price fallback' );
echo "Artifact product structured data tests passed.\n";
