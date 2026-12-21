<?php
/**
 * Tests the public static-generation icon settings.
 */
define( 'ABSPATH', __DIR__ . '/' );

function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function wp_json_encode( $value ) { return json_encode( $value ); }
function esc_url_raw( $value ) { return 0 === strpos( $value, 'https://' ) ? $value : ''; }
function __( $message, $domain = '' ) { return $message; }
function funkycommerce_has_woocommerce() { return true; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function funkycommerce_control_center_settings() {
	return array(
		'favicon_svg_url' => 'https://cms.example.test/favicon.svg',
		'favicon_ico_url' => 'https://cms.example.test/favicon.ico',
		'apple_touch_url' => 'https://cms.example.test/apple.png',
		'build_webhook_url' => 'private-webhook',
		'merchant_return_policy' => '{"countries":["PL"],"category":"finite","days":14}',
		'merchant_shipping_rates' => '[{"country":"PL","rate":0,"currency":"PLN"}]',
	);
}

require dirname( __DIR__ ) . '/inc/merchant-policy.php';
require dirname( __DIR__ ) . '/inc/build-webhooks.php';
$config = funkycommerce_static_generation_config();
if ( 'https://cms.example.test/favicon.svg' !== $config['faviconSvgUrl']
	|| 'https://cms.example.test/favicon.ico' !== $config['faviconIcoUrl']
	|| 'https://cms.example.test/apple.png' !== $config['appleTouchUrl']
	|| in_array( 'private-webhook', $config, true )
	|| 14 !== $config['merchantPolicy']['returns']['merchantReturnDays']
	|| 0 !== $config['merchantPolicy']['shipping'][0]['shippingRate']['value'] ) {
	fwrite( STDERR, "Static icon settings were not exposed safely.\n" );
	exit( 1 );
}
echo "Static icon settings tests passed.\n";
