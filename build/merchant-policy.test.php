<?php
define( 'ABSPATH', __DIR__ );
function __( $message, $domain = '' ) { return $message; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function wp_json_encode( $value ) { return json_encode( $value ); }
function get_woocommerce_currencies() { return array( 'PLN' => 'Zloty', 'EUR' => 'Euro' ); }
function funkycommerce_has_woocommerce() { return $GLOBALS['woo_enabled']; }
function funkycommerce_has_woocommerce_graphql() { return true; }
function funkycommerce_control_center_settings() { return $GLOBALS['settings']; }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function register_graphql_object_type( $name, $config ) { $GLOBALS['graphql_types'][ $name ] = $config; }
function register_graphql_field( $type, $name, $config ) { $GLOBALS['graphql_fields'][ $type ][ $name ] = $config; }
function wc_get_product( $id ) { return $GLOBALS['product'] ?? null; }
function WC() {
	static $woo;
	if ( ! $woo ) {
		$woo = new stdClass();
		$woo->countries = new class {
			public function get_countries() { return array( 'PL' => 'Poland', 'DE' => 'Germany' ); }
		};
	}
	return $woo;
}
require_once __DIR__ . '/../inc/merchant-policy.php';

function expect_policy( $valid, $key, $json ) {
	$result = funkycommerce_parse_merchant_policy( $key, $json );
	if ( $valid !== ( '' === $result['error'] ) ) {
		fwrite( STDERR, 'Unexpected validation for ' . $key . ': ' . $json . "\n" );
		exit( 1 );
	}
}

expect_policy( true, 'merchant_return_policy', '{}' );
expect_policy( true, 'merchant_return_policy', '{"countries":["PL","DE"],"category":"finite","days":14,"method":"mail","fees":"free","url":"https://shop.example/returns/"}' );
expect_policy( true, 'merchant_return_policy', '{"countries":["PL"],"category":"unlimited"}' );
expect_policy( true, 'merchant_return_policy', '{"countries":["PL"],"category":"not_permitted"}' );
expect_policy( false, 'merchant_return_policy', '[]' );
expect_policy( false, 'merchant_return_policy', '{"countries":["PL"],"category":"finite"}' );
expect_policy( false, 'merchant_return_policy', '{"countries":["PL","PL"],"category":"finite","days":14}' );
expect_policy( false, 'merchant_return_policy', '{"countries":{"first":"PL"},"category":"finite","days":14}' );
expect_policy( false, 'merchant_return_policy', '{"countries":["pl"],"category":"finite","days":14}' );
expect_policy( false, 'merchant_return_policy', '{"countries":["ZZ"],"category":"finite","days":14}' );
expect_policy( false, 'merchant_return_policy', '{"countries":["PL"],"category":"finite","days":14,"url":"javascript:alert(1)"}' );
expect_policy( false, 'merchant_return_policy', '{"countries":["PL"],"category":"not_permitted","method":"mail"}' );
expect_policy( true, 'merchant_shipping_rates', '[]' );
expect_policy( true, 'merchant_shipping_rates', '[{"country":"PL","rate":0,"currency":"PLN"},{"country":"DE","rate":12.5,"currency":"EUR"}]' );
expect_policy( true, 'merchant_shipping_rates', '[{"country":"PL","rate":0,"currency":"PLN","handling":{"min":0,"max":1},"transit":{"min":1,"max":3}}]' );
expect_policy( false, 'merchant_shipping_rates', '[{"country":"PL","rate":0,"currency":"PLN","handling":{"min":0,"max":1}}]' );
expect_policy( false, 'merchant_shipping_rates', '[{"country":"PL","rate":0,"currency":"PLN","handling":{"min":0,"max":1},"transit":{"min":4,"max":3}}]' );
expect_policy( false, 'merchant_shipping_rates', '[{"country":"PL","rate":0,"currency":"PLN","handling":{"min":0,"max":1},"transit":{"min":1.5,"max":3}}]' );
expect_policy( false, 'merchant_shipping_rates', '{}' );
expect_policy( false, 'merchant_shipping_rates', '[{"country":"PL","rate":-1,"currency":"PLN"}]' );
expect_policy( false, 'merchant_shipping_rates', '[{"country":"PL","rate":1,"currency":"ZZZ"}]' );
expect_policy( false, 'merchant_shipping_rates', '[{"country":"PL","rate":12,"currency":"PLN","minimum":50}]' );
expect_policy( false, 'merchant_shipping_rates', '[{"country":"PL","rate":0,"currency":"PLN"},{"country":"PL","rate":5,"currency":"PLN"}]' );
$GLOBALS['woo_enabled'] = true;
$GLOBALS['settings'] = array(
	'merchant_return_policy' => '{"countries":["PL","DE"],"category":"finite","days":14,"method":"mail","fees":"free","url":"https://shop.example/returns/"}',
	'merchant_shipping_rates' => '[{"country":"PL","rate":0,"currency":"PLN","handling":{"min":0,"max":1},"transit":{"min":1,"max":3}},{"country":"DE","rate":12.5,"currency":"EUR"}]',
);
$public = funkycommerce_public_merchant_policy();
if ( $public['returns']['merchantReturnDays'] !== 14
	|| $public['returns']['applicableCountry'] !== array( 'PL', 'DE' )
	|| $public['returns']['returnPolicyCategory'] !== 'https://schema.org/MerchantReturnFiniteReturnWindow'
	|| $public['returns']['returnFees'] !== 'https://schema.org/FreeReturn'
	|| $public['shipping'][0]['shippingRate']['value'] !== 0
	|| $public['shipping'][1]['shippingDestination']['addressCountry'] !== 'DE'
	|| $public['shipping'][0]['deliveryTime']['handlingTime']['minValue'] !== 0
	|| $public['shipping'][0]['deliveryTime']['transitTime']['maxValue'] !== 3
	|| $public['shipping'][0]['deliveryTime']['transitTime']['unitCode'] !== 'DAY'
	|| isset( $public['shipping'][1]['deliveryTime'] )
) {
	fwrite( STDERR, "Unexpected public policy schema.\n" );
	exit( 1 );
}
$GLOBALS['settings']['merchant_return_policy'] = '{"countries":["PL"],"category":"not_permitted"}';
$public = funkycommerce_public_merchant_policy();
if ( $public['returns']['returnPolicyCategory'] !== 'https://schema.org/MerchantReturnNotPermitted' || isset( $public['returns']['merchantReturnDays'] ) ) {
	fwrite( STDERR, "Unexpected non-returnable policy.\n" );
	exit( 1 );
}
$GLOBALS['settings']['merchant_shipping_rates'] = '[{"country":"PL","rate":5,"currency":"PLN","minimum":50}]';
$public = funkycommerce_public_merchant_policy();
if ( $public['shipping'] !== array() || ! $public['returns'] ) {
	fwrite( STDERR, "Invalid shipping rates were published.\n" );
	exit( 1 );
}
$GLOBALS['woo_enabled'] = false;
if ( funkycommerce_public_merchant_policy() !== array( 'returns' => null, 'shipping' => array() ) ) {
	fwrite( STDERR, "Policy was published without WooCommerce.\n" );
	exit( 1 );
}
require_once __DIR__ . '/../inc/navigation-commerce.php';
funkycommerce_register_navigation_commerce_graphql();
if ( 'String' !== $GLOBALS['graphql_types']['FunkyCommerceStorefrontConfig']['fields']['merchantPolicy']['type'] ) {
	fwrite( STDERR, "Merchant policy GraphQL field was not registered.\n" );
	exit( 1 );
}
$GLOBALS['woo_enabled'] = true;
$resolve_policy = $GLOBALS['graphql_types']['FunkyCommerceStorefrontConfig']['fields']['merchantPolicy']['resolve'];
$resolved_policy = json_decode( $resolve_policy(), true );
if ( 'MerchantReturnPolicy' !== ( $resolved_policy['returns']['@type'] ?? null ) || array() !== ( $resolved_policy['shipping'] ?? null ) ) {
	fwrite( STDERR, "Merchant policy GraphQL resolver returned unexpected data.\n" );
	exit( 1 );
}
$resolve_shipping = $GLOBALS['graphql_fields']['Product']['funkycommerceRequiresShipping']['resolve'];
$GLOBALS['product'] = new class {
	public $type = 'simple';
	public $shipping = true;
	public function is_type( $type ) { return $this->type === $type; }
	public function needs_shipping() { return $this->shipping; }
};
$source = (object) array( 'databaseId' => 42 );
if ( true !== $resolve_shipping( $source ) ) {
	fwrite( STDERR, "Physical product shipping applicability was not exposed.\n" );
	exit( 1 );
}
$GLOBALS['product']->shipping = false;
if ( false !== $resolve_shipping( $source ) ) {
	fwrite( STDERR, "Virtual product was treated as physical.\n" );
	exit( 1 );
}
$GLOBALS['product']->type = 'external';
if ( null !== $resolve_shipping( $source ) || null !== $resolve_shipping( (object) array() ) ) {
	fwrite( STDERR, "Unsupported product shipping applicability was inferred.\n" );
	exit( 1 );
}
echo "Merchant policy validation tests passed.\n";
