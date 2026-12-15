<?php
define( 'ABSPATH', __DIR__ . '/' );

function add_action( ...$args ) {}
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
