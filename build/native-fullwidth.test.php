<?php
define( 'ABSPATH', __DIR__ . '/' );
define( 'FUNKYCOMMERCE_HEADLESS_VERSION', 'test' );

function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function funkycommerce_storefront_layout_settings() { return array( 'themeMaxWidthPx' => $GLOBALS['preview_width'] ); }
function get_theme_file_path( $path ) { return __DIR__ . '/../' . $path; }
function get_theme_file_uri( $path ) { return '/theme/' . $path; }
function wp_style_is( $handle, $status ) { return 'funkycommerce-frontend-theme' === $handle && $GLOBALS['native_style_status'] === $status; }
function wp_get_theme() { return new class { public function get( $field ) { return 'test'; } }; }
function wp_enqueue_style( $handle, ...$args ) { $GLOBALS['enqueued_styles'][] = $handle; }
function wp_register_style( ...$args ) {}
function wp_add_inline_style( ...$args ) {}
function __( $text, $domain = '' ) { return $text; }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES ); }
function sanitize_html_class( $value ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', $value ); }
function shortcode_atts( $defaults, $atts, $tag ) { return array_merge( $defaults, array_intersect_key( $atts, $defaults ) ); }
function funkycommerce_apply_content_shortcode_aliases( $atts, $tag ) { return $atts; }
function funkycommerce_normalize_shortcode_attribute( $value, $definition ) { return (string) $value; }
function funkycommerce_content_shortcode_schemas() {
	$hero = array(
		'title' => 'Title', 'height' => '', 'image' => '', 'variant' => 'split',
		'primary_cta_label' => '', 'primary_cta_href' => '', 'primary_cta_target' => '', 'primary_cta_rel' => '',
		'secondary_cta_label' => '', 'secondary_cta_href' => '', 'secondary_cta_target' => '', 'secondary_cta_rel' => '',
		'heading_level' => 'h1', 'kicker' => '', 'description' => '',
	);
	$slider = array(
		'titles' => 'Slide', 'descriptions' => '', 'images' => '', 'kickers' => '', 'type' => 'campaign',
		'slides' => '1', 'title' => 'Highlights', 'description' => '', 'image' => '', 'kicker' => '',
		'primary_cta_label' => '', 'primary_cta_href' => '', 'primary_cta_target' => '', 'primary_cta_rel' => '',
		'secondary_cta_label' => '', 'secondary_cta_href' => '', 'secondary_cta_target' => '', 'secondary_cta_rel' => '',
		'layout' => '3/3', 'navigation' => 'none', 'autoplay' => '0', 'loop' => 'false',
	);
	$schemas = array();
	foreach ( array( 'hero' => $hero, 'slider' => $slider ) as $tag => $defaults ) {
		foreach ( $defaults as $key => $value ) {
			$schemas[ $tag ][ $key ] = array( 'default' => $value, 'type' => 'text' );
		}
		$schemas[ $tag ]['fullwidth'] = array( 'default' => 'false', 'type' => 'boolean' );
	}
	return $schemas;
}

require __DIR__ . '/../inc/native-shortcodes.php';
require __DIR__ . '/../inc/backend-preview.php';

$GLOBALS['preview_width'] = 1280;
$GLOBALS['funkycommerce_backend_preview_active'] = true;
foreach ( array( '' => true, 'enqueued' => false, 'done' => false ) as $status => $should_enqueue ) {
	$GLOBALS['native_style_status'] = $status;
	$GLOBALS['enqueued_styles'] = array();
	funkycommerce_backend_preview_enqueue_styles();
	if ( in_array( 'funkycommerce-backend-preview-tailwind', $GLOBALS['enqueued_styles'], true ) !== $should_enqueue ) {
		fwrite( STDERR, "Native previews must not enqueue the same stylesheet twice.\n" );
		exit( 1 );
	}
}

foreach ( array( 960, 1440 ) as $width ) {
	$GLOBALS['preview_width'] = $width;
	$preview_css = funkycommerce_backend_preview_styles_css();
	if (
		false === strpos( $preview_css, "--funky-content-max-width:{$width}px" )
		|| false === strpos( $preview_css, '--wp--style--global--content-size:var(--funky-content-max-width);--wp--style--global--wide-size:var(--funky-content-max-width);}' )
		|| false === strpos( $preview_css, '.wp-block-post-content .alignfull .alignwide{max-width:var(--funky-content-max-width);margin-inline:auto;}' )
		|| false === strpos( $preview_css, '.wp-block-post-content .wp-block-group.alignfull{max-width:none;width:100%;}' )
		|| false !== strpos( $preview_css, 'img{border-radius:var(--theme-radius)' )
	) {
		fwrite( STDERR, "Preview content must use the configured $width px width without capping full-width groups.\n" );
		exit( 1 );
	}
	$native_css = funkycommerce_native_content_layout_css( 'body', $width );
	if ( false === strpos( $native_css, 'body .wp-block-post-content{--funky-content-max-width:' . $width . 'px' ) ) {
		fwrite( STDERR, "Native content must use the configured $width px width.\n" );
		exit( 1 );
	}
}

$page_template = file_get_contents( __DIR__ . '/../templates/page.html' );
$theme_css     = file_get_contents( __DIR__ . '/../assets/css/theme-source.css' );
$theme_json    = json_decode( file_get_contents( __DIR__ . '/../theme.json' ), true );
if (
	false !== strpos( $page_template, 'wp:post-title' )
	|| false === strpos( $page_template, 'wp:post-content' )
	|| ! preg_match( '/\.sf-shell-content\s*\{\s*padding:\s*0\s*;/', $theme_css )
	|| isset( $theme_json['styles']['blocks']['core/image']['border']['radius'] )
	|| isset( $theme_json['styles']['blocks']['core/post-featured-image']['border']['radius'] )
) {
	fwrite( STDERR, "Page template or native content defaults override the editor.\n" );
	exit( 1 );
}

foreach ( array( 'hero' => 'funkycommerce_native_render_hero', 'slider' => 'funkycommerce_native_render_slider' ) as $name => $render ) {
	foreach ( array( 'true' => true, 'false' => false ) as $value => $expected ) {
		$html = $render( array( 'fullwidth' => $value ) );
		$has_alignment = 1 === preg_match( '/class="[^"]*\\balignfull\\b/', $html );
		if ( $has_alignment !== $expected ) {
			fwrite( STDERR, "$name fullwidth=$value produced incorrect alignment: $html\n" );
			exit( 1 );
		}
	}
}
echo "Native full-width shortcode tests passed.\n";
