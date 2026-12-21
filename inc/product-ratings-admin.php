<?php
/**
 * Read-only WooCommerce product rating monitoring.
 *
 * @package FunkyCommerceHeadless
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function funkycommerce_add_product_ratings_admin_page() {
	if ( ! funkycommerce_has_woocommerce() ) {
		return;
	}
	add_submenu_page(
		'woocommerce',
		__( 'Product Ratings', 'funkycommerce-headless' ),
		__( 'Product Ratings', 'funkycommerce-headless' ),
		'manage_woocommerce',
		'funkycommerce-product-ratings',
		'funkycommerce_render_product_ratings_admin_page'
	);
}
add_action( 'admin_menu', 'funkycommerce_add_product_ratings_admin_page', 20 );

function funkycommerce_render_product_ratings_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'You do not have permission to view product ratings.', 'funkycommerce-headless' ) );
	}
	if ( ! funkycommerce_has_woocommerce() ) {
		wp_die( esc_html__( 'WooCommerce is required to view product ratings.', 'funkycommerce-headless' ) );
	}

	$page  = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
	$query = new WP_Query(
		array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => 20,
			'paged'                  => $page,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Product Ratings', 'funkycommerce-headless' ); ?></h1>
		<p><?php esc_html_e( 'Approved review ratings and guest ratings are combined, matching the public storefront. Pending reviews are not included.', 'funkycommerce-headless' ); ?></p>
		<table class="widefat striped">
			<thead><tr>
				<th><?php esc_html_e( 'Product', 'funkycommerce-headless' ); ?></th>
				<th><?php esc_html_e( 'Average', 'funkycommerce-headless' ); ?></th>
				<th><?php esc_html_e( 'Ratings', 'funkycommerce-headless' ); ?></th>
				<th><?php esc_html_e( 'Distribution (1–5 stars)', 'funkycommerce-headless' ); ?></th>
				<th><?php esc_html_e( 'Reviews', 'funkycommerce-headless' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $query->posts ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No published products on this page.', 'funkycommerce-headless' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $query->posts as $product ) : ?>
					<?php
					$summary     = funkycommerce_rating_summary( 'product', $product->ID );
					$edit_url    = get_edit_post_link( $product->ID, '' );
					$reviews_url = add_query_arg( array( 'p' => $product->ID, 'comment_type' => 'review' ), admin_url( 'edit-comments.php' ) );
					?>
					<tr>
						<td>
							<?php if ( $edit_url ) : ?><a href="<?php echo esc_url( $edit_url ); ?>"><?php endif; ?>
							<?php echo esc_html( get_the_title( $product ) ); ?>
							<?php if ( $edit_url ) : ?></a><?php endif; ?>
						</td>
						<td><?php echo null === $summary['average'] ? '—' : esc_html( number_format_i18n( $summary['average'], 1 ) . ' / 5' ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $summary['count'] ) ); ?></td>
						<td><?php echo esc_html( implode( ' / ', array_map( 'number_format_i18n', $summary['histogram'] ) ) ); ?></td>
						<td><a href="<?php echo esc_url( $reviews_url ); ?>"><?php esc_html_e( 'Manage reviews', 'funkycommerce-headless' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>
		<?php
		if ( $query->max_num_pages > 1 ) {
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%', admin_url( 'admin.php?page=funkycommerce-product-ratings' ) ),
						'format'  => '',
						'current' => $page,
						'total'   => $query->max_num_pages,
					)
				)
			);
		}
		?>
	</div>
	<?php
}
