<?php
define( 'ABSPATH', __DIR__ . '/' );

$ard_errors = array();

function __( $text, $domain = null ) { return $text; }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function wp_unslash( $value ) { return $value; }
function add_settings_error( $setting, $code, $message ) {
	global $ard_errors;
	$ard_errors[] = $code;
}
require dirname( __DIR__ ) . '/inc/control-center.php';

function ard_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, $message . PHP_EOL );
		exit( 1 );
	}
}

$field = array( 'type' => 'json', 'label' => 'ARD', 'default' => '{"entries":[]}' );
$valid = '{"entries":[{"identifier":"urn:air:example.com:service","displayName":"Service","type":"application/json","url":"https://example.com/service"}]}';
ard_assert( $valid === funkycommerce_sanitize_control_field( 'ard_json', $field, $valid, '' ), 'Valid ARD JSON should be retained.' );
foreach ( array( '{}', '[]', '{"entries":{}}', '{broken' ) as $invalid ) {
	ard_assert( 'previous' === funkycommerce_sanitize_control_field( 'ard_json', $field, $invalid, 'previous' ), 'Invalid ARD JSON must preserve the previous setting.' );
}
ard_assert( 4 === count( $ard_errors ), 'Each invalid manifest must report a settings error.' );

echo "ARD settings tests passed.\n";
