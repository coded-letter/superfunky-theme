<?php
/**
 * Bounded public title and permalink-slug search for the storefront.
 *
 * @package FunkyCommerceHeadless
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function funkycommerce_storefront_search_sql( $search, $query ) {
	$needle = $query->get( 'funkycommerce_title_search' );
	if ( ! is_string( $needle ) || '' === $needle ) {
		return $search;
	}
	global $wpdb;
	$path = wp_parse_url( $needle, PHP_URL_PATH );
	$part = is_string( $path ) ? basename( untrailingslashit( $path ) ) : $needle;
	$slug = sanitize_title( rawurldecode( $part ) );
	$title_like = '%' . $wpdb->esc_like( $needle ) . '%';
	$slug_like  = '%' . $wpdb->esc_like( $slug ) . '%';
	if ( '' === $slug ) {
		return $wpdb->prepare( " AND ({$wpdb->posts}.post_title LIKE %s)", $title_like );
	}
	return $wpdb->prepare( " AND ({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_name LIKE %s)", $title_like, $slug_like );
}
add_filter( 'posts_search', 'funkycommerce_storefront_search_sql', 1, 2 );

function funkycommerce_search_post_is_public( $post ) {
	if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return false;
	}
	if ( 'product' === $post->post_type ) {
		$seller = (int) get_post_meta( $post->ID, '_seller_user_id', true );
		if ( $seller && ( ! get_userdata( $seller ) || ! funkycommerce_is_community_profile_public( $seller ) ) ) {
			return false;
		}
	}
	if ( 'community_post' === $post->post_type ) {
		return funkycommerce_is_community_profile_public( (int) $post->post_author );
	}
	if ( 'post' === $post->post_type ) {
		$author = get_userdata( $post->post_author );
		if ( $author && array_intersect( array( 'creator', 'collaborator' ), (array) $author->roles ) ) {
			return funkycommerce_is_community_profile_public( (int) $post->post_author );
		}
	}
	return true;
}

function funkycommerce_storefront_title_search( WP_REST_Request $request ) {
	$needle = trim( sanitize_text_field( (string) $request->get_param( 'search' ) ) );
	if ( strlen( $needle ) < 2 || strlen( $needle ) > 200 ) {
		return new WP_Error( 'funkycommerce_invalid_search', __( 'Search must contain between 2 and 200 bytes.', 'funkycommerce-headless' ), array( 'status' => 400 ) );
	}
	$language = sanitize_key( (string) $request->get_param( 'language' ) );
	$scope    = (string) $request->get_param( 'scope' );
	$types    = array( 'posts' => 'post', 'pages' => 'page' );
	if ( 'blog' !== $scope ) {
		$types = array_merge( array( 'products' => 'product' ), $types, array( 'communityPosts' => 'community_post' ) );
	}
	$result = array();
	foreach ( $types as $key => $type ) {
		$result[ $key ] = array( 'nodes' => array() );
		if ( ! post_type_exists( $type ) || ! is_post_type_viewable( $type ) ) {
			continue;
		}
		$args = array(
			'post_type'                  => $type,
			'post_status'                => 'publish',
			'has_password'               => false,
			'posts_per_page'             => 30,
			'no_found_rows'              => true,
			'ignore_sticky_posts'        => true,
			'orderby'                    => array( 'date' => 'DESC', 'ID' => 'DESC' ),
			'suppress_filters'           => false,
			's'                          => $needle,
			'funkycommerce_title_search' => $needle,
		);
		if ( $language ) {
			$args['lang'] = $language;
		}
		if ( 'product' === $type && function_exists( 'wc_get_product_visibility_term_ids' ) ) {
			$visibility = wc_get_product_visibility_term_ids();
			if ( ! empty( $visibility['exclude-from-search'] ) ) {
				$args['tax_query'] = array(
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'term_taxonomy_id',
						'terms'    => array( (int) $visibility['exclude-from-search'] ),
						'operator' => 'NOT IN',
					),
				);
			}
		}
		if ( 'community_post' === $type ) {
			$visible = funkycommerce_visible_community_user_ids();
			$args['author__in'] = $visible ? $visible : array( 0 );
			if ( ! $visible ) {
				continue;
			}
		}
		$query = new WP_Query( $args );
		foreach ( $query->posts as $post ) {
			if ( ! funkycommerce_search_post_is_public( $post ) ) {
				continue;
			}
			$link = get_permalink( $post );
			$path = is_string( $link ) ? wp_make_link_relative( $link ) : '';
			if ( ! is_string( $path ) || '/' !== substr( $path, 0, 1 ) || '//' === substr( $path, 0, 2 ) ) {
				continue;
			}
			$result[ $key ]['nodes'][] = array(
				'id'         => $type . ':' . $post->ID,
				'databaseId' => (int) $post->ID,
				'title'      => $post->post_title,
				'name'       => $post->post_title,
				'slug'       => $post->post_name,
				'uri'        => $path,
			);
			if ( count( $result[ $key ]['nodes'] ) >= ( 'page' === $type ? 4 : 6 ) ) {
				break;
			}
		}
	}
	return rest_ensure_response( $result );
}

function funkycommerce_register_storefront_title_search() {
	register_rest_route(
		'funkycommerce/v1',
		'/title-search',
		array(
			'methods'             => 'GET',
			'callback'            => 'funkycommerce_storefront_title_search',
			'permission_callback' => '__return_true',
			'args'                => array(
				'search'   => array( 'type' => 'string', 'required' => true ),
				'language' => array( 'type' => 'string', 'default' => '' ),
				'scope'    => array( 'type' => 'string', 'enum' => array( 'all', 'blog' ), 'default' => 'all' ),
			),
		)
	);
}
add_action( 'rest_api_init', 'funkycommerce_register_storefront_title_search' );
