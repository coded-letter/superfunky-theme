<?php
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['menus'] = array();
$GLOBALS['layout'] = 'grid-4';
function add_filter( ...$args ) {}
function funkycommerce_is_headless_mode() { return $GLOBALS['headless'] ?? false; }
function get_nav_menu_locations() { return array( 'header' => 1, 'footer' => 2 ); }
function wp_get_nav_menu_items( $id ) { return $GLOBALS['menus'][ $id ] ?? false; }
function _wp_menu_item_classes_by_context( &$items ) {}
function sanitize_html_class( $value ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', $value ); }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES ); }
function esc_html__( $value, $domain = '' ) { return esc_html( $value ); }
function __( $value, $domain = '' ) { return $value; }
function esc_url( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES ); }
function wp_kses_post( $value ) { return strip_tags( $value, '<p><strong>' ); }
function funkycommerce_control_center_settings() { return array( 'layout_footer_columns' => $GLOBALS['layout'] ); }
require __DIR__ . '/../inc/native-navigation.php';
function item( $id, $parent, $title, $classes = array(), $target = '', $description = '', $xfn = '' ) {
	return (object) array( 'ID' => $id, 'menu_item_parent' => $parent, 'title' => $title, 'classes' => $classes, 'target' => $target, 'description' => $description, 'xfn' => $xfn, 'url' => '/test-' . $id, 'attr_title' => '' );
}
function check( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, $message . "\n" ); exit( 1 ); }
}
$GLOBALS['menus'][1] = array(
	item( 1, 0, 'Shop', array( 'mega-3', 'open' ), '_blank', '<p>Browse</p><script>bad</script>', 'nofollow' ),
	item( 2, 1, 'Products' ),
	item( 3, 2, 'Category' ),
);
$header = funkycommerce_native_classic_menu( 'header' );
check( false !== strpos( $header, 'fc-native-mega' ) && false !== strpos( $header, '--fc-menu-columns:3' ), 'Mega menu columns are missing.' );
check( false !== strpos( $header, 'rel="nofollow noopener noreferrer"' ), 'New-tab rel is unsafe.' );
check( false !== strpos( $header, '<details class="fc-native-menu-expand" open>' ), 'Initially open menu class was ignored.' );
check( false !== strpos( $header, '<p>Browse</p>' ) && false === strpos( $header, '<script>' ), 'Description was not sanitized.' );
check( false !== strpos( $header, 'Category' ), 'Nested menu item is missing.' );
check( false !== strpos( funkycommerce_native_classic_menu( 'mobile' ), 'Products' ), 'Mobile menu should fall back to header.' );
check( false !== strpos( funkycommerce_native_classic_menu( 'footer' ), 'fc-native-footer-column' ), 'Footer should fall back to header columns.' );
$GLOBALS['menus'][2] = array( item( 4, 0, 'Company', array( 'expanded' ) ), item( 5, 4, 'About' ) );
$GLOBALS['layout'] = 'accordion-single';
$footer = funkycommerce_native_classic_menu( 'footer' );
check( false !== strpos( $footer, '<details open><summary>Company</summary>' ), 'Footer accordion setting was ignored.' );
check( false !== strpos( $footer, 'About' ) && false === strpos( $footer, 'Products' ), 'Assigned footer menu was not used.' );
$block = array( 'blockName' => 'core/navigation', 'attrs' => array( 'className' => 'sf-shell-navigation' ) );
check( false !== strpos( funkycommerce_native_render_navigation_block( 'original', $block ), 'Products' ), 'Native header block should use classic menu.' );
$GLOBALS['menus'] = array();
check( 'original' === funkycommerce_native_render_navigation_block( 'original', $block ), 'Unassigned header menus must preserve the navigation block.' );
$footer_block = array( 'blockName' => 'core/navigation', 'attrs' => array( 'className' => 'sf-shell-footer__navigation' ) );
check( 'original footer' === funkycommerce_native_render_navigation_block( 'original footer', $footer_block ), 'Unassigned footer menus must preserve the navigation block.' );
$GLOBALS['headless'] = true;
check( 'original' === funkycommerce_native_render_navigation_block( 'original', $block ), 'Headless output must be unchanged.' );
echo "Native navigation tests passed.\n";
