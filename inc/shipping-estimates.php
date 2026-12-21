<?php
/**
 * Optional per-zone-method delivery estimates.
 *
 * @package FunkyCommerceHeadless
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function funkycommerce_shipping_estimate_fields( $fields ) {
	foreach ( array( 'min' => __( 'Minimum delivery time', 'funkycommerce-headless' ), 'max' => __( 'Maximum delivery time', 'funkycommerce-headless' ) ) as $key => $title ) {
		$fields[ 'funkycommerce_delivery_' . $key ] = array(
			'title'             => $title,
			'type'              => 'number',
			'default'           => '',
			'desc_tip'          => true,
			'description'       => __( 'Business days including handling. Set both values, or leave both empty.', 'funkycommerce-headless' ),
			'custom_attributes' => array( 'min' => '0', 'max' => '365', 'step' => '1' ),
		);
	}
	return $fields;
}

function funkycommerce_register_shipping_estimate_fields( $methods ) {
	foreach ( array_keys( $methods ) as $method_id ) {
		add_filter( 'woocommerce_shipping_instance_form_fields_' . $method_id, 'funkycommerce_shipping_estimate_fields' );
		add_filter( 'woocommerce_shipping_' . $method_id . '_instance_settings_values', 'funkycommerce_validate_shipping_estimate_settings', 10, 2 );
	}
	return $methods;
}
add_filter( 'woocommerce_shipping_methods', 'funkycommerce_register_shipping_estimate_fields' );

function funkycommerce_validate_shipping_estimate_rest_request( $response, $handler, $request ) {
	if ( is_wp_error( $response ) || ! in_array( $request->get_method(), array( 'POST', 'PUT', 'PATCH' ), true )
		|| ! preg_match( '#^/wc/v[123]/shipping/zones/([0-9]+)/methods/([0-9]+)$#', $request->get_route(), $matches ) ) {
		return $response;
	}
	$settings = $request->get_param( 'settings' );
	if ( ! is_array( $settings ) || ( ! array_key_exists( 'funkycommerce_delivery_min', $settings ) && ! array_key_exists( 'funkycommerce_delivery_max', $settings ) ) ) {
		return $response;
	}
	$zone    = WC_Shipping_Zones::get_zone( (int) $matches[1] );
	$methods = $zone ? $zone->get_shipping_methods() : array();
	$method  = $methods[ (int) $matches[2] ] ?? false;
	if ( ! $method ) {
		return $response;
	}
	$old = get_option( $method->get_instance_option_key(), array() );
	$min = (string) ( $settings['funkycommerce_delivery_min'] ?? $old['funkycommerce_delivery_min'] ?? '' );
	$max = (string) ( $settings['funkycommerce_delivery_max'] ?? $old['funkycommerce_delivery_max'] ?? '' );
	if ( ( '' === $min && '' === $max ) || funkycommerce_valid_shipping_estimate( $min, $max ) ) {
		return $response;
	}
	return new WP_Error(
		'funkycommerce_invalid_delivery_estimate',
		__( 'Delivery estimate was not saved: enter both whole numbers from 0 to 365, with the minimum no greater than the maximum.', 'funkycommerce-headless' ),
		array( 'status' => 400 )
	);
}
add_filter( 'rest_request_before_callbacks', 'funkycommerce_validate_shipping_estimate_rest_request', 10, 3 );

function funkycommerce_valid_shipping_estimate( $min, $max ) {
	$min = (string) $min;
	$max = (string) $max;
	return preg_match( '/^(0|[1-9][0-9]{0,2})$/', $min ) && preg_match( '/^(0|[1-9][0-9]{0,2})$/', $max )
		&& (int) $min <= (int) $max && (int) $max <= 365;
}

function funkycommerce_validate_shipping_estimate_settings( $settings, $method ) {
	$min = (string) ( $settings['funkycommerce_delivery_min'] ?? '' );
	$max = (string) ( $settings['funkycommerce_delivery_max'] ?? '' );
	if ( ( '' === $min && '' === $max ) || funkycommerce_valid_shipping_estimate( $min, $max ) ) {
		return $settings;
	}
	$previous = get_option( $method->get_instance_option_key(), array() );
	$settings['funkycommerce_delivery_min'] = $previous['funkycommerce_delivery_min'] ?? '';
	$settings['funkycommerce_delivery_max'] = $previous['funkycommerce_delivery_max'] ?? '';
	if ( class_exists( 'WC_Admin_Settings' ) ) {
		WC_Admin_Settings::add_error( __( 'Delivery estimate was not saved: enter both whole numbers from 0 to 365, with the minimum no greater than the maximum.', 'funkycommerce-headless' ) );
	}
	return $settings;
}

function funkycommerce_shipping_estimate_for_rate( $rate ) {
	$method_id = $rate->get_method_id();
	$instance  = $rate->get_instance_id();
	if ( ! $instance || ! preg_match( '/^[a-z0-9_-]+$/', $method_id ) ) {
		return null;
	}
	$settings = get_option( 'woocommerce_' . $method_id . '_' . $instance . '_settings', array() );
	$min      = (string) ( $settings['funkycommerce_delivery_min'] ?? '' );
	$max      = (string) ( $settings['funkycommerce_delivery_max'] ?? '' );
	if ( ! funkycommerce_valid_shipping_estimate( $min, $max ) ) {
		return null;
	}
	return array( 'min' => (int) $min, 'max' => (int) $max );
}

function funkycommerce_add_shipping_estimates( $rates ) {
	foreach ( $rates as $rate ) {
		if ( ! is_object( $rate ) || ! is_callable( array( $rate, 'get_method_id' ) )
			|| ! is_callable( array( $rate, 'get_instance_id' ) ) || ! is_callable( array( $rate, 'add_meta_data' ) ) ) {
			continue;
		}
		$estimate = funkycommerce_shipping_estimate_for_rate( $rate );
		if ( null === $estimate ) {
			continue;
		}
		$range = $estimate['min'] === $estimate['max']
			? (string) $estimate['min']
			: $estimate['min'] . '–' . $estimate['max'];
		/* translators: %s: a range of business days. */
		$label = sprintf( __( '%s business days (including handling)', 'funkycommerce-headless' ), $range );
		$rate->add_meta_data( 'funkycommerce_delivery_min_days', (string) $estimate['min'] );
		$rate->add_meta_data( 'funkycommerce_delivery_max_days', (string) $estimate['max'] );
		$rate->add_meta_data( 'funkycommerce_delivery_estimate', $label );
		if ( is_callable( array( $rate, 'set_delivery_time' ) ) ) {
			$rate->set_delivery_time( $label );
		}
	}
	return $rates;
}
add_filter( 'woocommerce_package_rates', 'funkycommerce_add_shipping_estimates', 20 );

function funkycommerce_shipping_estimate_meta_label( $display_key, $meta ) {
	$labels = array(
		'funkycommerce_delivery_min_days' => __( 'Minimum delivery time (business days)', 'funkycommerce-headless' ),
		'funkycommerce_delivery_max_days' => __( 'Maximum delivery time (business days)', 'funkycommerce-headless' ),
		'funkycommerce_delivery_estimate' => __( 'Delivery estimate', 'funkycommerce-headless' ),
	);
	return isset( $labels[ $meta->key ] ) ? $labels[ $meta->key ] : $display_key;
}
add_filter( 'woocommerce_order_item_display_meta_key', 'funkycommerce_shipping_estimate_meta_label', 10, 2 );

function funkycommerce_invalidate_shipping_estimates( $option, $old_value, $value ) {
	if ( ! preg_match( '/^woocommerce_[a-z0-9_-]+_[0-9]+_settings$/', $option )
		|| ! is_array( $old_value ) || ! is_array( $value ) ) {
		return;
	}
	foreach ( array( 'funkycommerce_delivery_min', 'funkycommerce_delivery_max' ) as $key ) {
		if ( (string) ( $old_value[ $key ] ?? '' ) !== (string) ( $value[ $key ] ?? '' ) ) {
			if ( class_exists( 'WC_Cache_Helper' ) ) {
				WC_Cache_Helper::get_transient_version( 'shipping', true );
			}
			return;
		}
	}
}
add_action( 'updated_option', 'funkycommerce_invalidate_shipping_estimates', 10, 3 );

function funkycommerce_invalidate_added_shipping_estimates( $option, $value ) {
	funkycommerce_invalidate_shipping_estimates( $option, array(), $value );
}
add_action( 'added_option', 'funkycommerce_invalidate_added_shipping_estimates', 10, 2 );
