<?php
define( 'ABSPATH', __DIR__ . '/' );
$errors = array();
function __( $text, $domain = null ) { return $text; }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function add_settings_error( $setting, $code, $message ) {
	global $errors;
	$errors[] = $code;
}
require dirname( __DIR__ ) . '/inc/control-center.php';
$field = array( 'type' => 'number', 'min' => 0, 'max' => 1000000 );
foreach ( array( '0', '1', '500', '1000000' ) as $valid ) {
	if ( $valid !== funkycommerce_sanitize_control_field( 'security_media_upload_limit_kb', $field, $valid, '5' ) ) {
		fwrite( STDERR, "Valid media upload limit was rejected.\n" );
		exit( 1 );
	}
}
foreach ( array( '-1', '1000001', 'abc', '1.5', '' ) as $invalid ) {
	if ( '5' !== funkycommerce_sanitize_control_field( 'security_media_upload_limit_kb', $field, $invalid, '5' ) ) {
		fwrite( STDERR, "Invalid media upload limit did not preserve the previous setting.\n" );
		exit( 1 );
	}
}
if ( 5 !== count( $errors ) ) {
	fwrite( STDERR, "Invalid media upload limits must produce settings errors.\n" );
	exit( 1 );
}
echo "Media upload setting tests passed.\n";
