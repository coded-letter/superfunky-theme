<?php
define( 'ABSPATH', __DIR__ . '/' );
$ard_rules = array();
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function funkycommerce_control_center_settings() {
	return array( 'rss_feeds_enabled' => 'no', 'product_feed_enabled' => 'no' );
}
function add_rewrite_rule( $pattern, $target, $position ) {
	global $ard_rules;
	$ard_rules[ $pattern ] = $target;
}
require dirname( __DIR__ ) . '/inc/seo-feeds.php';
$document = funkycommerce_seo_documents()['.well-known/ard.json'];
if ( 'ard_enabled' !== $document['enabled'] || 'ard_json' !== $document['value'] ) {
	fwrite( STDERR, "ARD document settings are incorrect.\n" );
	exit( 1 );
}
funkycommerce_register_feed_routes();
$matched = array_filter(
	$ard_rules,
	static function ( $target, $pattern ) {
		return preg_match( '#' . $pattern . '#', '.well-known/ard.json' ) && 'index.php?funkycommerce_seo_document=.well-known%2Fard.json' === $target;
	},
	ARRAY_FILTER_USE_BOTH
);
if ( 1 !== count( $matched ) ) {
	fwrite( STDERR, "The well-known ARD route did not resolve to the document.\n" );
	exit( 1 );
}
echo "ARD route tests passed.\n";
