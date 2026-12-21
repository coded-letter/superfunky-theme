<?php
/**
 * Validate public merchant policy settings.
 *
 * @package FunkyCommerceHeadless
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function funkycommerce_merchant_policy_country_valid( $country ) {
	if ( ! is_string( $country ) || ! preg_match( '/^[A-Z]{2}$/D', $country ) ) {
		return false;
	}
	if ( function_exists( 'WC' ) && WC() && isset( WC()->countries ) ) {
		return array_key_exists( $country, WC()->countries->get_countries() );
	}
	return true;
}

/**
 * Parse the merchant-entered policy without inferring WooCommerce rates.
 *
 * @param string $key Setting key.
 * @param string $json JSON supplied by an administrator.
 * @return array{value:mixed,error:string}
 */
function funkycommerce_parse_merchant_policy( $key, $json ) {
	$root  = json_decode( $json );
	$value = json_decode( $json, true );
	if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $value ) ) {
		return array( 'value' => null, 'error' => __( 'Enter valid JSON in the format shown.', 'funkycommerce-headless' ) );
	}
	if ( 'merchant_return_policy' === $key ) {
		if ( ! is_object( $root ) ) {
			return array( 'value' => null, 'error' => __( 'Return policy must be a JSON object.', 'funkycommerce-headless' ) );
		}
		if ( array() === $value ) {
			return array( 'value' => null, 'error' => '' );
		}
		$countries = $value['countries'] ?? null;
		$category  = $value['category'] ?? '';
		$days      = $value['days'] ?? null;
		$method    = $value['method'] ?? '';
		$fees      = $value['fees'] ?? '';
		$url       = $value['url'] ?? '';
		$keys      = array( 'countries', 'category', 'days', 'method', 'fees', 'url' );
		if ( array_diff( array_keys( $value ), $keys ) || ! isset( $root->countries ) || ! is_array( $root->countries ) || ! is_array( $countries ) || ! $countries || count( $countries ) > 50
			|| ! in_array( $category, array( 'finite', 'unlimited', 'not_permitted' ), true )
			|| ( 'finite' === $category && ( ! is_int( $days ) || $days < 0 || $days > 3650 ) )
			|| ( 'finite' !== $category && null !== $days )
			|| ! in_array( $method, array( '', 'mail', 'store', 'kiosk' ), true )
			|| ! in_array( $fees, array( '', 'free', 'customer' ), true )
			|| ( 'not_permitted' === $category && ( '' !== $method || '' !== $fees ) )
			|| ! is_string( $url ) || ( '' !== $url && ( ! filter_var( $url, FILTER_VALIDATE_URL ) || 'https' !== strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) ) )
		) {
			return array( 'value' => null, 'error' => __( 'Return policy fields are invalid; check countries, category, days, method, fees and HTTPS URL.', 'funkycommerce-headless' ) );
		}
		foreach ( $countries as $country ) {
			if ( ! funkycommerce_merchant_policy_country_valid( $country ) ) {
				return array( 'value' => null, 'error' => __( 'Use valid uppercase two-letter country codes.', 'funkycommerce-headless' ) );
			}
		}
		if ( count( array_unique( $countries ) ) !== count( $countries ) ) {
			return array( 'value' => null, 'error' => __( 'Remove duplicate country codes.', 'funkycommerce-headless' ) );
		}
		return array( 'value' => array( 'countries' => $countries, 'category' => $category, 'days' => $days, 'method' => $method, 'fees' => $fees, 'url' => $url ), 'error' => '' );
	}
	if ( 'merchant_shipping_rates' !== $key || ! is_array( $root ) || count( $value ) > 50 ) {
		return array( 'value' => null, 'error' => __( 'Shipping rates must be an array of at most 50 country rates.', 'funkycommerce-headless' ) );
	}
	$seen = array();
	foreach ( $value as $rate ) {
		if ( ! is_array( $rate ) || array_diff( array_keys( $rate ), array( 'country', 'rate', 'currency', 'handling', 'transit' ) )
			|| ! funkycommerce_merchant_policy_country_valid( $rate['country'] ?? null )
			|| ! is_string( $rate['currency'] ?? null ) || ! preg_match( '/^[A-Z]{3}$/D', $rate['currency'] )
			|| ( function_exists( 'get_woocommerce_currencies' ) && ! array_key_exists( $rate['currency'], get_woocommerce_currencies() ) )
			|| ! isset( $rate['rate'] ) || ( ! is_int( $rate['rate'] ) && ! is_float( $rate['rate'] ) )
			|| ! is_finite( (float) $rate['rate'] ) || $rate['rate'] < 0 || $rate['rate'] > 1000000
			|| isset( $seen[ $rate['country'] ] )
		) {
			return array( 'value' => null, 'error' => __( 'Each shipping rate needs a unique country, non-negative numeric rate and three-letter currency.', 'funkycommerce-headless' ) );
		}
		if ( isset( $rate['handling'] ) || isset( $rate['transit'] ) || array_key_exists( 'handling', $rate ) || array_key_exists( 'transit', $rate ) ) {
			foreach ( array( 'handling', 'transit' ) as $period ) {
				$range = $rate[ $period ] ?? null;
				if ( ! is_array( $range ) || array_diff( array_keys( $range ), array( 'min', 'max' ) )
					|| ! isset( $range['min'], $range['max'] ) || ! is_int( $range['min'] ) || ! is_int( $range['max'] )
					|| $range['min'] < 0 || $range['max'] < $range['min'] || $range['max'] > 365
				) {
					return array( 'value' => null, 'error' => __( 'Specify both handling and transit ranges as non-negative integer min and max days.', 'funkycommerce-headless' ) );
				}
			}
		}
		$seen[ $rate['country'] ] = true;
	}
	return array( 'value' => $value, 'error' => '' );
}

/**
 * Public schema nodes, derived only from explicitly configured policies.
 *
 * @return array{returns:array|null,shipping:array}
 */
function funkycommerce_public_merchant_policy() {
	$empty = array( 'returns' => null, 'shipping' => array() );
	if ( ! function_exists( 'funkycommerce_has_woocommerce' ) || ! funkycommerce_has_woocommerce() ) {
		return $empty;
	}
	$settings = funkycommerce_control_center_settings();
	$return   = funkycommerce_parse_merchant_policy( 'merchant_return_policy', (string) ( $settings['merchant_return_policy'] ?? '{}' ) );
	$rates    = funkycommerce_parse_merchant_policy( 'merchant_shipping_rates', (string) ( $settings['merchant_shipping_rates'] ?? '[]' ) );
	if ( '' !== $return['error'] || '' !== $rates['error'] ) {
		error_log( 'FunkyCommerce merchant policy contains invalid saved settings; invalid policy data was omitted.' );
	}
	if ( '' === $return['error'] && $return['value'] ) {
		$policy = $return['value'];
		$categories = array( 'finite' => 'MerchantReturnFiniteReturnWindow', 'unlimited' => 'MerchantReturnUnlimitedWindow', 'not_permitted' => 'MerchantReturnNotPermitted' );
		$methods = array( 'mail' => 'ReturnByMail', 'store' => 'ReturnInStore', 'kiosk' => 'ReturnAtKiosk' );
		$fees = array( 'free' => 'FreeReturn', 'customer' => 'ReturnFeesCustomerResponsibility' );
		$empty['returns'] = array(
			'@type' => 'MerchantReturnPolicy',
			'applicableCountry' => $policy['countries'],
			'returnPolicyCategory' => 'https://schema.org/' . $categories[ $policy['category'] ],
		);
		if ( 'finite' === $policy['category'] ) {
			$empty['returns']['merchantReturnDays'] = $policy['days'];
		}
		if ( $policy['method'] ) {
			$empty['returns']['returnMethod'] = 'https://schema.org/' . $methods[ $policy['method'] ];
		}
		if ( $policy['fees'] ) {
			$empty['returns']['returnFees'] = 'https://schema.org/' . $fees[ $policy['fees'] ];
		}
		if ( $policy['url'] ) {
			$empty['returns']['merchantReturnLink'] = $policy['url'];
		}
	}
	if ( '' === $rates['error'] ) {
		foreach ( $rates['value'] as $rate ) {
			$detail = array(
				'@type' => 'OfferShippingDetails',
				'shippingDestination' => array( '@type' => 'DefinedRegion', 'addressCountry' => $rate['country'] ),
				'shippingRate' => array( '@type' => 'MonetaryAmount', 'value' => $rate['rate'], 'currency' => $rate['currency'] ),
			);
			if ( isset( $rate['handling'], $rate['transit'] ) ) {
				$detail['deliveryTime'] = array(
					'@type' => 'ShippingDeliveryTime',
					'handlingTime' => array( '@type' => 'QuantitativeValue', 'minValue' => $rate['handling']['min'], 'maxValue' => $rate['handling']['max'], 'unitCode' => 'DAY' ),
					'transitTime' => array( '@type' => 'QuantitativeValue', 'minValue' => $rate['transit']['min'], 'maxValue' => $rate['transit']['max'], 'unitCode' => 'DAY' ),
				);
			}
			$empty['shipping'][] = $detail;
		}
	}
	return $empty;
}
