<?php
/**
 * Classic WordPress menus for the native frontend.
 *
 * @package FunkyCommerceHeadless
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the assigned classic menu, with WordPress's current-item classes.
 */
function funkycommerce_native_menu_items( $location ) {
	$locations = get_nav_menu_locations();
	$menu_id   = $locations[ $location ] ?? 0;
	if ( ! $menu_id ) {
		return array();
	}
	$items = wp_get_nav_menu_items( $menu_id );
	if ( ! is_array( $items ) ) {
		return array();
	}
	_wp_menu_item_classes_by_context( $items );
	return $items;
}

/**
 * Render a classic menu item and its descendants.
 */
function funkycommerce_native_menu_item( $item, $children, $depth, $footer ) {
	$id       = (int) $item->ID;
	$classes  = array_values( array_filter( array_map( 'sanitize_html_class', (array) $item->classes ) ) );
	$expanded = (bool) array_intersect( $classes, array( 'expanded', 'open', 'is-open' ) );
	$nested   = $children[ $id ] ?? array();
	$rel      = preg_split( '/\s+/', trim( (string) $item->xfn ), -1, PREG_SPLIT_NO_EMPTY );
	if ( '_blank' === $item->target ) {
		$rel = array_unique( array_merge( $rel, array( 'noopener', 'noreferrer' ) ) );
	}
	$attrs = ' href="' . esc_url( $item->url ) . '"';
	$attrs .= $classes ? ' class="' . esc_attr( implode( ' ', $classes ) ) . '"' : '';
	$attrs .= $item->target ? ' target="' . esc_attr( $item->target ) . '"' : '';
	$attrs .= $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '';
	$attrs .= $item->attr_title ? ' title="' . esc_attr( $item->attr_title ) . '"' : '';
	$attrs .= in_array( 'current-menu-item', $classes, true ) ? ' aria-current="page"' : '';
	$link = '<a' . $attrs . '>' . esc_html( $item->title ) . '</a>';
	$description = trim( (string) $item->description );
	$description = $description ? '<div class="fc-native-menu-description">' . wp_kses_post( $description ) . '</div>' : '';
	$class = 'fc-native-menu-item' . ( $classes ? ' ' . implode( ' ', $classes ) : '' );
	$output = '<li class="' . esc_attr( $class ) . '">';

	if ( ! $nested ) {
		return $output . $link . $description . '</li>';
	}
	$mega = 0;
	if ( ! $footer && 0 === $depth ) {
		foreach ( $classes as $class_name ) {
			if ( preg_match( '/^mega-(2|3|4|5|6|7|8|9|1[0-4])$/', $class_name, $match ) ) {
				$mega = (int) $match[1];
				break;
			}
		}
		if ( ! $mega && in_array( 'mega', $classes, true ) ) {
			$mega = max( 2, min( 14, count( $nested ) ) );
		}
	}
	$label = sprintf( __( 'Toggle submenu for %s', 'funkycommerce-headless' ), $item->title );
	$output .= '<div class="fc-native-menu-row">' . $link
		. '<details class="fc-native-menu-expand"' . ( $expanded ? ' open' : '' ) . '>'
		. '<summary aria-label="' . esc_attr( $label ) . '"><span aria-hidden="true">&#8250;</span></summary>';
	$output .= '<ul class="fc-native-submenu' . ( $mega ? ' fc-native-mega' : '' ) . '"'
		. ( $mega ? ' style="--fc-menu-columns:' . $mega . '"' : '' ) . '>';
	foreach ( $nested as $child ) {
		$output .= funkycommerce_native_menu_item( $child, $children, $depth + 1, $footer );
	}
	return $output . '</ul></details></div>' . $description . '</li>';
}

/**
 * Render assigned header, mobile or footer menus.
 */
function funkycommerce_native_classic_menu( $location ) {
	$items = funkycommerce_native_menu_items( $location );
	if ( in_array( $location, array( 'mobile', 'footer' ), true ) && ! $items ) {
		$items = funkycommerce_native_menu_items( 'header' );
	}
	if ( ! $items ) {
		return '';
	}
	$children = array();
	$ids = array_fill_keys( array_map( static fn( $item ) => (int) $item->ID, $items ), true );
	foreach ( $items as $item ) {
		$parent = (int) $item->menu_item_parent;
		$children[ isset( $ids[ $parent ] ) ? $parent : 0 ][] = $item;
	}
	$footer = 'footer' === $location;
	$settings = $footer ? funkycommerce_control_center_settings() : array();
	$columns = $settings['layout_footer_columns'] ?? 'grid-4';
	if ( ! in_array( $columns, array( 'grid-1', 'grid-2-wide', 'grid-3', 'grid-4', 'grid-5', 'grid-6', 'grid-7', 'accordion-single' ), true ) ) {
		$columns = 'grid-4';
	}
	$label = $footer ? __( 'Footer navigation', 'funkycommerce-headless' ) : __( 'Main navigation', 'funkycommerce-headless' );
	$output = '<nav class="fc-native-navigation fc-native-navigation--' . esc_attr( $location ) . ( $footer ? ' fc-native-footer--' . esc_attr( $columns ) : '' ) . '" aria-label="' . esc_attr( $label ) . '">';
	if ( 'mobile' === $location ) {
		$output .= '<details class="fc-native-mobile-menu"><summary>' . esc_html__( 'Menu', 'funkycommerce-headless' ) . '</summary>';
	}
	$output .= '<ul class="fc-native-menu">';
	foreach ( $children[0] ?? array() as $item ) {
		if ( ! $footer ) {
			$output .= funkycommerce_native_menu_item( $item, $children, 0, false );
			continue;
		}
		$classes = array_values( array_filter( array_map( 'sanitize_html_class', (array) $item->classes ) ) );
		$accordion = 'accordion-single' === $columns;
		$expanded = (bool) array_intersect( $classes, array( 'expanded', 'open', 'is-open' ) );
		$output .= '<li class="fc-native-footer-column">';
		$output .= $accordion ? '<details' . ( $expanded ? ' open' : '' ) . '><summary>' . esc_html( $item->title ) . '</summary>' : '<h3>' . esc_html( $item->title ) . '</h3>';
		if ( trim( (string) $item->description ) ) {
			$output .= '<div class="fc-native-menu-description">' . wp_kses_post( $item->description ) . '</div>';
		}
		$output .= '<ul class="fc-native-footer-links">';
		$footer_items = $children[ (int) $item->ID ] ?? array();
		if ( ! $footer_items ) {
			$single = clone $item;
			$single->description = '';
			$footer_items = array( $single );
		}
		foreach ( $footer_items as $footer_item ) {
			$output .= funkycommerce_native_menu_item( $footer_item, $children, 1, true );
		}
		$output .= '</ul>' . ( $accordion ? '</details>' : '' ) . '</li>';
	}
	$output .= '</ul>';
	if ( 'mobile' === $location ) {
		$output .= '</details>';
	}
	return $output . '</nav>';
}

function funkycommerce_native_render_navigation_block( $content, $block ) {
	if ( funkycommerce_is_headless_mode() || 'core/navigation' !== ( $block['blockName'] ?? '' ) ) {
		return $content;
	}
	$classes = preg_split( '/\s+/', trim( (string) ( $block['attrs']['className'] ?? '' ) ), -1, PREG_SPLIT_NO_EMPTY );
	if ( in_array( 'sf-shell-navigation', $classes, true ) ) {
		$menu = funkycommerce_native_classic_menu( 'header' ) . funkycommerce_native_classic_menu( 'mobile' );
		return '' !== $menu ? $menu : $content;
	}
	if ( in_array( 'sf-shell-footer__navigation', $classes, true ) ) {
		$menu = funkycommerce_native_classic_menu( 'footer' );
		return '' !== $menu ? $menu : $content;
	}
	return $content;
}
add_filter( 'render_block', 'funkycommerce_native_render_navigation_block', 10, 2 );
