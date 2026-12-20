<?php
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['headless'] = true;
$GLOBALS['active'] = true;
$GLOBALS['styles'] = true;
$GLOBALS['layout'] = array(
	'headerArrangement' => 'island',
	'headerSticky' => true,
	'showAnnouncementBar' => true,
	'showHeaderLogo' => true,
	'headerLogoVariant' => 'image',
	'showFooter' => true,
	'showFooterLogo' => true,
	'showFooterCopyright' => true,
);
$GLOBALS['menus'] = array();
function add_filter( ...$args ) {}
function funkycommerce_is_headless_mode() { return $GLOBALS['headless']; }
function funkycommerce_backend_preview_active() { return $GLOBALS['active']; }
function wp_style_is( $handle, $status ) { return $GLOBALS['styles']; }
function funkycommerce_storefront_layout_settings() { return $GLOBALS['layout']; }
function pll_current_language( $field ) { return 'pl'; }
function funkycommerce_storefront_control_settings( $language = '' ) {
	$GLOBALS['used_language'] = $language;
	return array(
		'branding' => array( 'storeName' => 'Example & Co', 'tagline' => 'Tagline', 'logoUrl' => 'https://example.test/logo.png', 'promoHtml' => '<strong>Sale</strong><script>bad</script>' ),
		'footer' => array( 'copyrightText' => '<p>Copyright</p><script>bad</script>', 'showThemeCredit' => true, 'themeCredit' => '<p>Credit</p>' ),
	);
}
function funkycommerce_control_center_settings() { return array( 'layout_footer_columns' => 'grid-3' ); }
function get_nav_menu_locations() { return array( 'header' => 1, 'mobile' => 2, 'footer' => 3 ); }
function wp_get_nav_menu_items( $id ) { return $GLOBALS['menus'][ $id ] ?? false; }
function _wp_menu_item_classes_by_context( &$items ) {}
function sanitize_html_class( $value ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', $value ); }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES ); }
function esc_html__( $value, $domain = '' ) { return esc_html( $value ); }
function __( $value, $domain = '' ) { return $value; }
function esc_url( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES ); }
function wp_kses_post( $value ) { return strip_tags( $value, '<p><strong>' ); }
function home_url( $path ) { return 'https://example.test' . $path; }
require __DIR__ . '/../inc/native-navigation.php';
require __DIR__ . '/../inc/backend-preview-chrome.php';
function preview_item( $id, $parent, $title ) {
	return (object) array( 'ID' => $id, 'menu_item_parent' => $parent, 'title' => $title, 'classes' => array(), 'target' => '', 'description' => '', 'xfn' => '', 'url' => '/test-' . $id, 'attr_title' => '' );
}
function preview_check( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, $message . "\n" ); exit( 1 ); }
}
$header = array( 'blockName' => 'core/template-part', 'attrs' => array( 'slug' => 'header' ) );
$footer = array( 'blockName' => 'core/template-part', 'attrs' => array( 'slug' => 'footer' ) );
$script = '<!-- funkycommerce:theme-js:start --><script id="funkycommerce-theme-inline-js">theme()</script><!-- funkycommerce:theme-js:end -->';
$original = '<header>Original header</header>';
$original_footer = '<footer>Original footer</footer>' . $script;
preview_check( $original === funkycommerce_preview_render_chrome( $original, $header ), 'Unassigned menu must preserve the template.' );
$GLOBALS['menus'][1] = array( preview_item( 1, 0, 'Shop' ), preview_item( 2, 1, 'Products' ) );
$GLOBALS['menus'][2] = array( preview_item( 3, 0, 'Mobile' ) );
$GLOBALS['menus'][3] = array( preview_item( 4, 0, 'Company' ), preview_item( 5, 4, 'About' ) );
foreach ( array( 'headless', 'active', 'styles' ) as $gate ) {
	$GLOBALS[ $gate ] = false;
	preview_check( $original === funkycommerce_preview_render_chrome( $original, $header ), "$gate must gate preview replacement." );
	$GLOBALS[ $gate ] = true;
}
preview_check( $original === funkycommerce_preview_render_chrome( $original, array( 'blockName' => 'core/group', 'attrs' => array( 'slug' => 'header' ) ) ), 'Other blocks must be unchanged.' );
preview_check( $original === funkycommerce_preview_render_chrome( $original, array( 'blockName' => 'core/template-part', 'attrs' => array( 'slug' => 'sidebar' ) ) ), 'Other template parts must be unchanged.' );
$rendered = funkycommerce_preview_render_chrome( $original, $header );
preview_check( false !== strpos( $rendered, 'fc-preview-header--island' ) && false !== strpos( $rendered, 'fc-preview-header--sticky' ), 'Header layout settings must be reflected.' );
preview_check( false !== strpos( $rendered, 'Products' ) && false !== strpos( $rendered, 'Mobile' ), 'Desktop, mobile and nested menus must be present.' );
preview_check( false !== strpos( $rendered, 'aria-label="Example &amp; Co"' ) && false !== strpos( $rendered, 'logo.png' ), 'Image-only branding needs an accessible label.' );
preview_check( false !== strpos( $rendered, '<strong>Sale</strong>' ) && false === strpos( $rendered, '<script>' ), 'Announcement must be sanitized.' );
preview_check( 'pl' === $GLOBALS['used_language'], 'Localized branding should use the current language.' );
$rendered = funkycommerce_preview_render_chrome( $original_footer, $footer );
preview_check( false !== strpos( $rendered, 'fc-native-footer--grid-3' ) && false !== strpos( $rendered, 'About' ), 'Footer columns and links must be present.' );
preview_check( false !== strpos( $rendered, '<p>Copyright</p>' ) && false !== strpos( $rendered, '<p>Credit</p>' ), 'Footer copyright and credit must be present.' );
preview_check( 1 === substr_count( $rendered, $script ) && false === strpos( $rendered, '<script>bad' ), 'Preserve the theme script once without unsafe footer HTML.' );
$GLOBALS['layout']['showFooter'] = false;
preview_check( $script === funkycommerce_preview_render_chrome( $original_footer, $footer ), 'Hidden footer must keep theme behaviors.' );
$GLOBALS['layout']['showFooter'] = true;
$GLOBALS['layout']['showHeaderLogo'] = false;
$GLOBALS['layout']['showAnnouncementBar'] = false;
$GLOBALS['layout']['headerSticky'] = false;
$rendered = funkycommerce_preview_render_chrome( $original, $header );
preview_check( false === strpos( $rendered, 'fc-preview-brand' ) && false === strpos( $rendered, 'fc-preview-announcement' ) && false === strpos( $rendered, '--sticky' ), 'Disabled header options must stay hidden.' );
echo "Headless preview chrome tests passed.\n";
