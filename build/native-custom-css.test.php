<?php
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['native_test_options'] = array( 'funkycommerce_header_visibility_recovery_1' => 'yes' );
$GLOBALS['native_test_headless'] = false;
$GLOBALS['native_test_style_state'] = '';
$GLOBALS['native_test_preview_style_state'] = '';
$GLOBALS['native_test_preview'] = false;
$GLOBALS['native_test_hooks'] = array();

function add_action( $name, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['native_test_hooks'][ $name ][ $callback ] = $priority;
}
function add_filter( $name, $callback, $priority = 10, $accepted_args = 1 ) {
	add_action( $name, $callback, $priority, $accepted_args );
}
function get_option( $name, $default = false ) {
	return $GLOBALS['native_test_options'][ $name ] ?? $default;
}
function funkycommerce_is_headless_mode() {
	return $GLOBALS['native_test_headless'];
}
function wp_style_is( $handle, $status ) {
	return ( 'funkycommerce-frontend-theme' === $handle && $GLOBALS['native_test_style_state'] === $status )
		|| ( 'funkycommerce-backend-preview-tailwind' === $handle && $GLOBALS['native_test_preview_style_state'] === $status );
}
function funkycommerce_backend_preview_active() {
	return $GLOBALS['native_test_preview'];
}
function funkycommerce_control_center_sections() {
	return array(
		array(
			'fields' => array(
				'custom_css'          => array( 'type' => 'code' ),
				'custom_css_deferred' => array( 'type' => 'code' ),
				'enabled_currencies'  => array( 'type' => 'currencies' ),
				'currency_rate_mode'  => array( 'type' => 'text' ),
				'frontend_url'        => array( 'type' => 'url' ),
			),
		),
	);
}
function sanitize_key( $value ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $value ) );
}

require __DIR__ . '/../inc/control-center.php';
require __DIR__ . '/../inc/frontend-theme.php';

function native_css_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, $message . "\n" );
		exit( 1 );
	}
}
function native_css_output() {
	ob_start();
	funkycommerce_render_native_custom_css();
	return ob_get_clean();
}

native_css_assert( 110 === $GLOBALS['native_test_hooks']['wp_head']['funkycommerce_render_native_custom_css'], 'Custom CSS must follow WordPress Additional CSS.' );
native_css_assert( '' === native_css_output(), 'Empty settings must not emit CSS.' );

$GLOBALS['native_test_options']['funkycommerce_control_center'] = array(
	'custom_css'          => '.hero { color: red; }',
	'custom_css_deferred' => '.footer { color: blue; }',
);
$output = native_css_output();
native_css_assert( false !== strpos( $output, 'id="funkycommerce-native-critical-css">.hero { color: red; }' ), 'Critical CSS must be applied.' );
native_css_assert( false !== strpos( $output, 'id="funkycommerce-native-deferred-css" media="print">.footer { color: blue; }' ), 'Deferred CSS must start inactive for screen media.' );
native_css_assert( false !== strpos( $output, '<noscript><style>.footer { color: blue; }</style></noscript>' ), 'Deferred CSS must work without JavaScript.' );
native_css_assert( false !== strpos( $output, 'setTimeout(a,2000)' ) && false !== strpos( $output, "addEventListener('load'" ), 'Deferred CSS must activate on load or timeout.' );

$GLOBALS['native_test_options']['funkycommerce_control_center'] = array(
	'custom_css' => ".old { color: red; }\n/* storefront:deferred */\n.old-footer { color: blue; }",
);
$output = native_css_output();
native_css_assert( false !== strpos( $output, 'id="funkycommerce-native-critical-css">.old { color: red; }' ), 'Legacy critical CSS must be preserved.' );
native_css_assert( 1 === preg_match( '/media="print">\\s*\\.old-footer \\{ color: blue; \\}/', $output ), 'Legacy deferred marker must be respected.' );
unset( $GLOBALS['native_test_options']['funkycommerce_control_center'] );
$GLOBALS['native_test_options']['funkycommerce_custom_css'] = '.legacy { color: green; }';
native_css_assert( false !== strpos( native_css_output(), '.legacy { color: green; }' ), 'Legacy CSS option must be applied.' );

$GLOBALS['native_test_options']['funkycommerce_control_center'] = array( 'custom_css' => '</style><style>.safe{color:red}' );
$output = native_css_output();
native_css_assert( false === strpos( $output, '</style><style>' ), 'Stored CSS must not inject style tags.' );

$header = '<!-- funkycommerce:theme-css:start --><style id="funkycommerce-theme-inline-css">.header{color:red}</style><!-- funkycommerce:theme-css:end --><header>Header</header>';
$block = array( 'blockName' => 'core/template-part', 'attrs' => array( 'slug' => 'header' ) );
native_css_assert( $header === funkycommerce_native_remove_duplicate_header_css( $header, $block ), 'Inline fallback must remain if the stylesheet is unavailable.' );
foreach ( array( 'enqueued', 'done' ) as $state ) {
	$GLOBALS['native_test_style_state'] = $state;
	native_css_assert( '<header>Header</header>' === funkycommerce_native_remove_duplicate_header_css( $header, $block ), 'Duplicate header CSS must not override custom styles.' );
}
native_css_assert( $header === funkycommerce_native_remove_duplicate_header_css( $header, array( 'blockName' => 'core/template-part', 'attrs' => array( 'slug' => 'footer' ) ) ), 'Other template parts must be unchanged.' );

$GLOBALS['native_test_headless'] = true;
native_css_assert( '' === native_css_output(), 'Headless output must remain unchanged.' );
native_css_assert( $header === funkycommerce_native_remove_duplicate_header_css( $header, $block ), 'Headless header output must remain unchanged.' );
$GLOBALS['native_test_options']['funkycommerce_control_center'] = array(
	'custom_css'          => '.preview-critical { color: red; }',
	'custom_css_deferred' => '.preview-deferred { color: blue; }',
);
$GLOBALS['native_test_preview'] = true;
$output = native_css_output();
native_css_assert( false !== strpos( $output, 'id="funkycommerce-native-critical-css">.preview-critical { color: red; }' ), 'Headless previews must apply critical CSS.' );
native_css_assert( false !== strpos( $output, 'id="funkycommerce-native-deferred-css" media="print">.preview-deferred { color: blue; }' ), 'Headless previews must apply deferred CSS.' );
$GLOBALS['native_test_style_state'] = '';
native_css_assert( $header === funkycommerce_native_remove_duplicate_header_css( $header, $block ), 'Preview header fallback must remain if no stylesheet is available.' );
foreach ( array( 'enqueued', 'done' ) as $state ) {
	$GLOBALS['native_test_preview_style_state'] = $state;
	native_css_assert( '<header>Header</header>' === funkycommerce_native_remove_duplicate_header_css( $header, $block ), 'Preview stylesheet must replace the duplicate inline header CSS.' );
}
$GLOBALS['native_test_preview'] = false;
native_css_assert( '' === native_css_output(), 'Preview CSS must not leak into non-preview headless output.' );
native_css_assert( $header === funkycommerce_native_remove_duplicate_header_css( $header, $block ), 'Preview style state must not change non-preview headless output.' );
echo "Native custom CSS tests passed.\n";
