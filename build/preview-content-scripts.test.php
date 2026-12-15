<?php
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['preview_test_settings'] = array();
$GLOBALS['preview_test_type'] = 'page';
$GLOBALS['preview_test_logged_in'] = false;
$GLOBALS['preview_test_can_edit'] = false;
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function get_option( $name, $default = false ) { return $default; }
function funkycommerce_control_center_settings() { return $GLOBALS['preview_test_settings']; }
function get_post_type() { return $GLOBALS['preview_test_type']; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $value ) ); }
function wp_unslash( $value ) { return $value; }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function is_preview() { return true; }
function is_user_logged_in() { return $GLOBALS['preview_test_logged_in']; }
function get_queried_object_id() { return 123; }
function current_user_can( ...$args ) { return $GLOBALS['preview_test_can_edit']; }
function auth_redirect() { $GLOBALS['preview_test_redirected'] = true; }
function status_header( $status ) {}
function nocache_headers() {}
function esc_html__( $text, $domain ) { return $text; }
function wp_die( ...$args ) { throw new RuntimeException( 'Preview denied.' ); }
require __DIR__ . '/../inc/security-hardening.php';
require __DIR__ . '/../inc/backend-preview.php';

function preview_script_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, $message . "\n" );
		exit( 1 );
	}
}
$content = '<div>Example</div><script type="module" src="https://example.test/a.js" defer></script><script>window.test = true;</script>';
$map = array( 'page' => 'content_scripts_pages_enabled', 'post' => 'content_scripts_posts_enabled', 'product' => 'content_scripts_products_enabled' );
$GLOBALS['preview_test_settings'] = array( 'content_scripts_pages_enabled' => 'yes' );
funkycommerce_backend_preview_guard();
preview_script_assert( ! empty( $GLOBALS['preview_test_redirected'] ) && ! funkycommerce_backend_preview_active(), 'Anonymous preview must not be activated.' );
$GLOBALS['preview_test_logged_in'] = true;
try {
	funkycommerce_backend_preview_guard();
	preview_script_assert( false, 'An editor without permission must be denied.' );
} catch ( RuntimeException $error ) {
	preview_script_assert( ! funkycommerce_backend_preview_active(), 'Denied preview must not be activated.' );
}
$GLOBALS['preview_test_can_edit'] = true;
$GLOBALS['preview_test_settings']['backend_preview_enabled'] = 'no';
try {
	funkycommerce_backend_preview_guard();
	preview_script_assert( false, 'Disabled previews must be denied.' );
} catch ( RuntimeException $error ) {
	preview_script_assert( ! funkycommerce_backend_preview_active(), 'Disabled preview must not be activated.' );
}
foreach ( $map as $type => $setting ) {
	$GLOBALS['preview_test_type'] = $type;
	$GLOBALS['preview_test_settings'] = array( $setting => 'yes' );
	$_POST['post_type'] = $type;
	preview_script_assert( isset( funkycommerce_security_content_script_tags( array(), 'post' )['script'] ), "$type enabled save must retain the existing script allowlist." );
	funkycommerce_backend_preview_guard();
	preview_script_assert( funkycommerce_backend_preview_active(), 'Authorized preview must be activated.' );
	preview_script_assert( $content === funkycommerce_security_mark_content_scripts( $content ), "$type enabled preview should retain original scripts and attributes." );
	$GLOBALS['preview_test_settings'][ $setting ] = 'no';
	preview_script_assert( ! isset( funkycommerce_security_content_script_tags( array(), 'post' )['script'] ), "$type disabled save must not add scripts to the allowlist." );
	$blocked = funkycommerce_security_mark_content_scripts( $content );
	preview_script_assert( 2 === substr_count( $blocked, 'type="text/funkycommerce-cms"' ), "$type disabled preview must render scripts inert." );
	preview_script_assert( false !== strpos( $blocked, 'data-wp-block-html-type="module"' ), "$type disabled preview must preserve script type." );
	unset( $GLOBALS['funkycommerce_backend_preview_active'] );
	preview_script_assert( $content === funkycommerce_security_mark_content_scripts( $content ), "$type disabled ordinary output must remain unchanged." );
	$GLOBALS['preview_test_settings'][ $setting ] = 'yes';
	$marked = funkycommerce_security_mark_content_scripts( $content );
	preview_script_assert( 2 === substr_count( $marked, 'type="text/funkycommerce-cms"' ), "$type allowed ordinary output must retain existing marking." );
	preview_script_assert( $marked === funkycommerce_security_mark_content_scripts( $marked ), "$type marking must remain idempotent." );
}
$GLOBALS['preview_test_type'] = 'unknown';
$GLOBALS['preview_test_settings'] = array( 'content_scripts_pages_enabled' => 'yes' );
funkycommerce_backend_preview_guard();
preview_script_assert( false !== strpos( funkycommerce_security_mark_content_scripts( $content ), 'type="text/funkycommerce-cms"' ), 'Unsupported content types must not execute scripts in preview.' );
echo "Preview content script tests passed.\n";
