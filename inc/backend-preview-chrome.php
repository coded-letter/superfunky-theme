<?php
/**
 * Storefront-inspired chrome for authorized headless previews.
 *
 * @package FunkyCommerceHeadless
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function funkycommerce_preview_chrome_brand( $branding, $variant, $visible ) {
	if ( ! $visible ) {
		return '';
	}
	$name = (string) ( $branding['storeName'] ?? '' );
	$tagline = (string) ( $branding['tagline'] ?? '' );
	$image = (string) ( $branding['logoUrl'] ?? '' );
	if ( '' === $image ) {
		$image = (string) ( $branding['iconUrl'] ?? '' );
	}
	$variant = in_array( $variant, array( 'text', 'image', 'text-image' ), true ) ? $variant : 'text-image';
	$html = '<a class="fc-preview-brand" href="' . esc_url( home_url( '/' ) ) . '" aria-label="' . esc_attr( $name ) . '">';
	if ( 'text' !== $variant && '' !== $image ) {
		$html .= '<img class="fc-preview-brand__image" src="' . esc_url( $image ) . '" alt="" />';
	}
	if ( 'image' !== $variant || '' === $image ) {
		$html .= '<span class="fc-preview-brand__text"><strong>' . esc_html( $name ) . '</strong>';
		if ( '' !== $tagline ) {
			$html .= '<span>' . esc_html( $tagline ) . '</span>';
		}
		$html .= '</span>';
	}
	return $html . '</a>';
}

/**
 * Replace only header/footer template parts on authorized headless previews.
 * The ordinary native theme and Site Editor remain unchanged.
 */
function funkycommerce_preview_render_chrome( $content, $block ) {
	if (
		! funkycommerce_is_headless_mode()
		|| ! funkycommerce_backend_preview_active()
		|| 'core/template-part' !== ( $block['blockName'] ?? '' )
		|| ! ( wp_style_is( 'funkycommerce-backend-preview-tailwind', 'enqueued' ) || wp_style_is( 'funkycommerce-backend-preview-tailwind', 'done' ) )
	) {
		return $content;
	}
	$slug = $block['attrs']['slug'] ?? '';
	if ( ! in_array( $slug, array( 'header', 'footer' ), true ) ) {
		return $content;
	}

	$layout = funkycommerce_storefront_layout_settings();
	$language = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : '';
	$config = funkycommerce_storefront_control_settings( $language );
	$branding = $config['branding'];
	if ( 'header' === $slug ) {
		$menu = funkycommerce_native_classic_menu( 'header' );
		$mobile = funkycommerce_native_classic_menu( 'mobile' );
		if ( '' === $menu && '' === $mobile ) {
			return $content;
		}
		$arrangement = $layout['headerArrangement'] ?? 'classic';
		if ( ! in_array( $arrangement, array( 'classic', 'single-row', 'centered', 'island' ), true ) ) {
			$arrangement = 'classic';
		}
		$classes = 'fc-preview-header fc-preview-header--' . $arrangement;
		if ( $layout['headerSticky'] ?? true ) {
			$classes .= ' fc-preview-header--sticky';
		}
		$html = '<header class="' . esc_attr( $classes ) . '">';
		$html .= '<p class="fc-preview-notice">' . esc_html__( 'Storefront preview: layout is approximate.', 'funkycommerce-headless' ) . '</p>';
		if ( ! empty( $layout['showAnnouncementBar'] ) && ! empty( $branding['promoHtml'] ) ) {
			$html .= '<div class="fc-preview-announcement">' . wp_kses_post( $branding['promoHtml'] ) . '</div>';
		}
		$html .= '<div class="fc-preview-header__inner">';
		$html .= funkycommerce_preview_chrome_brand( $branding, $layout['headerLogoVariant'] ?? 'text-image', $layout['showHeaderLogo'] ?? true );
		$html .= $menu . $mobile . '</div></header>';
		return $html;
	}

	$theme_script = '';
	if ( preg_match( '/<!-- funkycommerce:theme-js:start -->\s*<script id="funkycommerce-theme-inline-js">.*?<\/script>\s*<!-- funkycommerce:theme-js:end -->/s', $content, $matches ) ) {
		$theme_script = $matches[0];
	}
	if ( ! ( $layout['showFooter'] ?? true ) ) {
		return $theme_script;
	}
	$menu = funkycommerce_native_classic_menu( 'footer' );
	if ( '' === $menu ) {
		return $content;
	}
	$html = '<footer class="fc-preview-footer"><div class="fc-preview-footer__inner">';
	$html .= funkycommerce_preview_chrome_brand( $branding, $layout['footerLogoVariant'] ?? 'text-image', $layout['showFooterLogo'] ?? true );
	$html .= $menu . '</div>';
	$footer = $config['footer'];
	$copyright = ! empty( $layout['showFooterCopyright'] ) ? (string) ( $footer['copyrightText'] ?? '' ) : '';
	$credit = ! empty( $footer['showThemeCredit'] ) ? (string) ( $footer['themeCredit'] ?? '' ) : '';
	if ( '' !== $copyright || '' !== $credit ) {
		$html .= '<div class="fc-preview-footer__meta">' . wp_kses_post( $copyright ) . wp_kses_post( $credit ) . '</div>';
	}
	return $html . '</footer>' . $theme_script;
}
add_filter( 'render_block', 'funkycommerce_preview_render_chrome', 20, 2 );
