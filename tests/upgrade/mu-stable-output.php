<?php
/**
 * Loaded only during the upgrade test. Removes output that changes on every
 * page load (random related products), so two runs can be diffed.
 *
 * @package RSFV
 */

add_filter( 'woocommerce_product_related_posts_shuffle', '__return_false' );

// No image sizes made in the background between the two captures.
add_filter( 'woocommerce_background_image_regeneration', '__return_false' );
add_filter( 'woocommerce_resize_images', '__return_false' );

// Related posts and products that themes pick at random.
add_filter(
	'posts_orderby',
	static function ( $orderby ) {
		return false !== stripos( $orderby, 'RAND(' ) ? $GLOBALS['wpdb']->posts . '.ID ASC' : $orderby;
	}
);
add_filter(
	'woocommerce_output_related_products_args',
	static function ( $args ) {
		$args['orderby'] = 'ID';
		$args['order']   = 'ASC';
		return $args;
	}
);

add_action(
	'wp',
	static function () {
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
	}
);

add_filter(
	'render_block',
	static function ( $html, $block ) {
		$name       = $block['blockName'] ?? '';
		$collection = $block['attrs']['collection'] ?? '';

		if ( 'woocommerce/related-products' === $name || 'woocommerce/product-collection/related' === $collection ) {
			return '';
		}

		return $html;
	},
	10,
	2
);
