<?php
define( 'ABSPATH', __DIR__ . '/' );
$settings = array( 'security_media_upload_limit_kb' => '500' );
$filters  = array();
$pagenow  = 'async-upload.php';
function __( $text, $domain = null ) { return $text; }
function wp_unslash( $value ) { return $value; }
function get_option( $key, $default = false ) { return $default; }
function funkycommerce_control_center_settings() {
	global $settings;
	return $settings;
}
function add_action( ...$args ) {}
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	global $filters;
	$filters[ $hook ][ $callback ] = $priority;
}
function remove_filter( $hook, $callback, $priority = 10 ) {
	global $filters;
	unset( $filters[ $hook ][ $callback ] );
}
require dirname( __DIR__ ) . '/inc/security-hardening.php';
function media_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, $message . PHP_EOL );
		exit( 1 );
	}
}
class Media_Test_Request {
	private $method;
	private $route;
	public function __construct( $method, $route ) {
		$this->method = $method;
		$this->route  = $route;
	}
	public function get_method() { return $this->method; }
	public function get_route() { return $this->route; }
}
$limit = 500000;
$file  = array( 'name' => 'image.jpg', 'size' => $limit, 'error' => 0 );
media_assert( $file === funkycommerce_security_media_admin_upload_prefilter( $file ), 'A file at the limit must be accepted.' );
$large = array_merge( $file, array( 'size' => $limit + 1 ) );
media_assert( false !== strpos( funkycommerce_security_media_admin_upload_prefilter( $large )['error'], '500 KB' ), 'An oversized media file must be rejected with its limit.' );
media_assert( 512 === funkycommerce_security_media_size_limit( 512 ), 'The hosting limit must not be increased.' );
media_assert( $limit === funkycommerce_security_media_size_limit( $limit * 2 ), 'The media interface must display the configured limit.' );
$file_with_error = array_merge( $large, array( 'error' => 1 ) );
media_assert( $file_with_error === funkycommerce_security_media_upload_prefilter( $file_with_error ), 'Existing upload errors must be preserved.' );
$settings['security_media_upload_limit_kb'] = '0';
media_assert( $large === funkycommerce_security_media_admin_upload_prefilter( $large ), 'The default must leave uploads unchanged.' );
$settings['security_media_upload_limit_kb'] = '500';
$pagenow = 'plugin-install.php';
media_assert( $large === funkycommerce_security_media_admin_upload_prefilter( $large ), 'Plugin uploads must not be restricted.' );
media_assert( $limit * 2 === funkycommerce_security_media_size_limit( $limit * 2 ), 'Plugin screens must retain their server limit.' );
$pagenow = 'admin-ajax.php';
$_REQUEST['action'] = 'upload-attachment';
media_assert( ! empty( funkycommerce_security_media_admin_upload_prefilter( $large )['error'] ), 'Media AJAX uploads must be restricted.' );
$_REQUEST['action'] = 'other-plugin-action';
media_assert( $large === funkycommerce_security_media_admin_upload_prefilter( $large ), 'Other AJAX uploads must not be restricted.' );

$path = tempnam( __DIR__, 'fc-media-' );
file_put_contents( $path, str_repeat( 'x', $limit + 1 ) );
$raw = array( 'name' => 'raw.jpg', 'tmp_name' => $path, 'error' => 0 );
media_assert( ! empty( funkycommerce_security_media_upload_prefilter( $raw )['error'] ), 'Raw REST uploads must use the temporary file size.' );
unlink( $path );
media_assert( ! empty( funkycommerce_security_media_upload_prefilter( $raw )['error'] ), 'Unknown upload sizes must produce an error.' );

$request = new Media_Test_Request( 'POST', '/wp/v2/media/' );
media_assert( 'response' === funkycommerce_security_media_rest_before_callbacks( 'response', null, $request ), 'REST response must be preserved.' );
media_assert( isset( $filters['wp_handle_upload_prefilter']['funkycommerce_security_media_upload_prefilter'], $filters['wp_handle_sideload_prefilter']['funkycommerce_security_media_upload_prefilter'] ), 'Both REST upload paths must be protected.' );
funkycommerce_security_media_rest_after_callbacks( 'response', null, $request );
media_assert( ! isset( $filters['wp_handle_upload_prefilter']['funkycommerce_security_media_upload_prefilter'] ) && ! isset( $filters['wp_handle_sideload_prefilter']['funkycommerce_security_media_upload_prefilter'] ), 'REST filters must be removed after the media request.' );
funkycommerce_security_media_rest_before_callbacks( null, null, new Media_Test_Request( 'POST', '/plugin/v1/upload' ) );
media_assert( ! isset( $filters['wp_handle_upload_prefilter']['funkycommerce_security_media_upload_prefilter'] ), 'Unrelated REST endpoints must not be restricted.' );
echo "Media upload limit tests passed.\n";
