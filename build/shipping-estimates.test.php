<?php
define( 'ABSPATH', __DIR__ );
$options = array();
$errors = array();
function add_filter( ...$args ) {}
function add_action( ...$args ) {}
function __( $text, $domain = '' ) { return $text; }
function get_option( $key, $default = false ) { global $options; return $options[ $key ] ?? $default; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
class WP_Error {
	public $code;
	public function __construct( $code, $message, $data ) { $this->code = $code; }
}
class WC_Shipping_Zones {
	public static function get_zone( $id ) { return 1 === $id ? new Test_Shipping_Zone() : false; }
}
class Test_Shipping_Zone {
	public function get_shipping_methods() { return array( 12 => new Test_Shipping_Rate() ); }
}
class Test_Request {
	private $settings;
	public function __construct( $settings ) { $this->settings = $settings; }
	public function get_method() { return 'POST'; }
	public function get_route() { return '/wc/v3/shipping/zones/1/methods/12'; }
	public function get_param( $name ) { return $this->settings; }
}
class WC_Admin_Settings {
	public static function add_error( $message ) { global $errors; $errors[] = $message; }
}
class WC_Cache_Helper {
	public static $changes = 0;
	public static function get_transient_version( $name, $refresh ) { ++self::$changes; }
}
class Test_Shipping_Rate {
	public $meta = array();
	public $delivery = '';
	public function get_method_id() { return 'flat_rate'; }
	public function get_instance_id() { return 12; }
	public function get_instance_option_key() { return 'woocommerce_flat_rate_12_settings'; }
	public function add_meta_data( $key, $value ) { $this->meta[ $key ] = $value; }
	public function set_delivery_time( $value ) { $this->delivery = $value; }
}
require_once __DIR__ . '/../inc/shipping-estimates.php';
function check_estimate( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, $message . "\n" ); exit( 1 ); }
}
$method = new Test_Shipping_Rate();
$options['woocommerce_flat_rate_12_settings'] = array( 'funkycommerce_delivery_min' => '2', 'funkycommerce_delivery_max' => '4' );
$rate = new Test_Shipping_Rate();
funkycommerce_add_shipping_estimates( array( $rate ) );
check_estimate( '2–4 business days (including handling)' === $rate->delivery, 'Configured range missing from rate.' );
check_estimate( '2' === $rate->meta['funkycommerce_delivery_min_days'], 'Minimum missing from order metadata.' );
check_estimate( $rate->delivery === $rate->meta['funkycommerce_delivery_estimate'], 'Estimate missing from order metadata.' );
check_estimate( 'Delivery estimate' === funkycommerce_shipping_estimate_meta_label( 'funkycommerce_delivery_estimate', (object) array( 'key' => 'funkycommerce_delivery_estimate' ) ), 'Order metadata label was not humanized.' );
check_estimate( 'Other' === funkycommerce_shipping_estimate_meta_label( 'Other', (object) array( 'key' => 'other' ) ), 'Unrelated order metadata was changed.' );
$bad = funkycommerce_validate_shipping_estimate_settings( array( 'funkycommerce_delivery_min' => '6', 'funkycommerce_delivery_max' => '3' ), $method );
check_estimate( '2' === $bad['funkycommerce_delivery_min'] && count( $errors ) === 1, 'Invalid ranges must retain previous settings and report an error.' );
check_estimate( funkycommerce_valid_shipping_estimate( '0', '365' ), 'Valid boundary rejected.' );
check_estimate( ! funkycommerce_valid_shipping_estimate( '1.5', '366' ), 'Invalid boundary accepted.' );
$response = funkycommerce_validate_shipping_estimate_rest_request( null, null, new Test_Request( array( 'funkycommerce_delivery_min' => '5' ) ) );
check_estimate( is_wp_error( $response ) && 'funkycommerce_invalid_delivery_estimate' === $response->code, 'Invalid REST partial update must fail explicitly.' );
$response = funkycommerce_validate_shipping_estimate_rest_request( null, null, new Test_Request( array( 'funkycommerce_delivery_min' => '3' ) ) );
check_estimate( null === $response, 'Valid REST partial update was rejected.' );
funkycommerce_invalidate_shipping_estimates( 'woocommerce_flat_rate_12_settings', array(), $options['woocommerce_flat_rate_12_settings'] );
check_estimate( 1 === WC_Cache_Helper::$changes, 'Shipping cache was not invalidated.' );
funkycommerce_invalidate_added_shipping_estimates( 'woocommerce_flat_rate_12_settings', $options['woocommerce_flat_rate_12_settings'] );
check_estimate( 2 === WC_Cache_Helper::$changes, 'New shipping settings did not invalidate the cache.' );
funkycommerce_invalidate_added_shipping_estimates( 'unrelated_option', $options['woocommerce_flat_rate_12_settings'] );
check_estimate( 2 === WC_Cache_Helper::$changes, 'Unrelated settings invalidated shipping.' );
echo "Shipping estimate tests passed.\n";
