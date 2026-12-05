<?php
/**
 * Test content for e2e and upgrade tests. Run with:
 *   npx wp-env run cli wp eval-file wp-content/plugins/really-simple-featured-video/tests/e2e/seed.php
 *
 * Uses only post meta keys that exist since 1.5.0, so it seeds both versions.
 * Safe to run again: it deletes its own content first.
 *
 * Media in tests/e2e/fixtures is generated test footage (ffmpeg testsrc/colour), no third-party content.
 *
 * @package RSFV
 */

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$rsfv_fixtures = __DIR__ . '/fixtures/';
$rsfv_admin    = get_user_by( 'login', 'admin' );
wp_set_current_user( $rsfv_admin ? $rsfv_admin->ID : 1 );

// Start clean.
$rsfv_old = get_posts(
	array(
		'post_type'      => array( 'post', 'page', 'product', 'product_variation', 'attachment' ),
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'meta_key'       => '_rsfv_e2e', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'fields'         => 'ids',
	)
);
foreach ( $rsfv_old as $rsfv_id ) {
	wp_delete_post( $rsfv_id, true );
}

/**
 * Copy a fixture into the uploads and attach it.
 *
 * @param string $file   Fixture file name.
 * @param int    $parent_id Parent post.
 *
 * @return int
 */
function rsfv_e2e_media( $file, $parent_id = 0 ) {
	$tmp = wp_tempnam( $file );
	copy( __DIR__ . '/fixtures/' . $file, $tmp );
	$id = media_handle_sideload(
		array(
			'name'     => $file,
			'tmp_name' => $tmp,
		),
		$parent_id
	);
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_rsfv_e2e', 1 );
	return $id;
}

/**
 * Create a post.
 *
 * @param array $args Post args.
 *
 * @return int
 */
function rsfv_e2e_post( $args ) {
	$id = wp_insert_post(
		array_merge(
			array(
				'post_status' => 'publish',
				'post_author' => get_current_user_id(),
			),
			$args
		)
	);
	update_post_meta( $id, '_rsfv_e2e', 1 );
	return $id;
}

$rsfv_ids = array();

$rsfv_video = rsfv_e2e_media( 'rsfv-test.mp4' );
$rsfv_red   = rsfv_e2e_media( 'rsfv-red.jpg' );
$rsfv_blue  = rsfv_e2e_media( 'rsfv-blue.jpg' );
$rsfv_green = rsfv_e2e_media( 'rsfv-green.jpg' );
$rsfv_tall  = rsfv_e2e_media( 'rsfv-vertical.mp4' );

// Products.
if ( ! class_exists( 'WC_Product_Simple' ) ) {
	WP_CLI::error( 'WooCommerce is not active, so there are no products to test.' );
}
if ( class_exists( 'WC_Product_Simple' ) ) {
	$rsfv_products = array(
		'rsfv-self-hosted-product' => array( 'RSFV Self Hosted Product', 'self', $rsfv_video ),
		'rsfv-youtube-product'     => array( 'RSFV YouTube Product', 'embed', 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' ),
		'rsfv-plain-product'       => array( 'RSFV Plain Product', '', '' ),
	);

	foreach ( $rsfv_products as $rsfv_slug => list( $rsfv_name, $rsfv_source, $rsfv_value ) ) {
		$rsfv_product = new WC_Product_Simple();
		$rsfv_product->set_name( $rsfv_name );
		$rsfv_product->set_slug( $rsfv_slug );
		$rsfv_product->set_status( 'publish' );
		$rsfv_product->set_regular_price( '19' );
		$rsfv_product->set_image_id( $rsfv_red );
		$rsfv_product->set_gallery_image_ids( array( $rsfv_blue, $rsfv_green ) );
		$rsfv_id = $rsfv_product->save();
		update_post_meta( $rsfv_id, '_rsfv_e2e', 1 );

		if ( 'self' === $rsfv_source ) {
			update_post_meta( $rsfv_id, 'rsfv_source', 'self' );
			update_post_meta( $rsfv_id, 'rsfv_featured_video', $rsfv_value );
		} elseif ( 'embed' === $rsfv_source ) {
			update_post_meta( $rsfv_id, 'rsfv_source', 'embed' );
			update_post_meta( $rsfv_id, 'rsfv_featured_embed_video', $rsfv_value );
		}

		$rsfv_ids[ $rsfv_slug ] = $rsfv_id;
	}

	// Vertical (9:16) self-hosted video, for the aspect ratio presets.
	$rsfv_product = new WC_Product_Simple();
	$rsfv_product->set_name( 'RSFV Vertical Product' );
	$rsfv_product->set_slug( 'rsfv-vertical-product' );
	$rsfv_product->set_status( 'publish' );
	$rsfv_product->set_regular_price( '19' );
	$rsfv_product->set_image_id( $rsfv_red );
	$rsfv_id = $rsfv_product->save();
	update_post_meta( $rsfv_id, '_rsfv_e2e', 1 );
	update_post_meta( $rsfv_id, 'rsfv_source', 'self' );
	update_post_meta( $rsfv_id, 'rsfv_featured_video', $rsfv_tall );
	$rsfv_ids['rsfv-vertical-product'] = $rsfv_id;

	// Variable product: each colour has its own image, and the video is the first slide.
	$rsfv_attribute = new WC_Product_Attribute();
	$rsfv_attribute->set_name( 'Colour' );
	$rsfv_attribute->set_options( array( 'Blue', 'Red' ) );
	$rsfv_attribute->set_visible( true );
	$rsfv_attribute->set_variation( true );

	$rsfv_product = new WC_Product_Variable();
	$rsfv_product->set_name( 'RSFV Variable Product' );
	$rsfv_product->set_slug( 'rsfv-variable-product' );
	$rsfv_product->set_status( 'publish' );
	$rsfv_product->set_image_id( $rsfv_red );
	$rsfv_product->set_gallery_image_ids( array( $rsfv_green ) );
	$rsfv_product->set_attributes( array( $rsfv_attribute ) );
	$rsfv_id = $rsfv_product->save();
	update_post_meta( $rsfv_id, '_rsfv_e2e', 1 );
	update_post_meta( $rsfv_id, 'rsfv_source', 'self' );
	update_post_meta( $rsfv_id, 'rsfv_featured_video', $rsfv_video );

	foreach ( array(
		'Blue' => $rsfv_blue,
		'Red'  => $rsfv_red,
	) as $rsfv_colour => $rsfv_image ) {
		$rsfv_variation = new WC_Product_Variation();
		$rsfv_variation->set_parent_id( $rsfv_id );
		$rsfv_variation->set_attributes( array( 'colour' => $rsfv_colour ) );
		$rsfv_variation->set_regular_price( '19' );
		$rsfv_variation->set_image_id( $rsfv_image );
		$rsfv_variation->set_status( 'publish' );
		$rsfv_variation_id = $rsfv_variation->save();
		update_post_meta( $rsfv_variation_id, '_rsfv_e2e', 1 );
	}
	WC_Product_Variable::sync( $rsfv_id );
	$rsfv_ids['rsfv-variable-product'] = $rsfv_id;
}

// Posts.
$rsfv_post = rsfv_e2e_post(
	array(
		'post_title'   => 'RSFV Video Post',
		'post_name'    => 'rsfv-video-post',
		'post_content' => '<!-- wp:paragraph --><p>A post with a featured video.</p><!-- /wp:paragraph -->',
	)
);
set_post_thumbnail( $rsfv_post, $rsfv_red );
update_post_meta( $rsfv_post, 'rsfv_source', 'self' );
update_post_meta( $rsfv_post, 'rsfv_featured_video', $rsfv_video );
$rsfv_ids['rsfv-video-post'] = $rsfv_post;

$rsfv_embed_post = rsfv_e2e_post(
	array(
		'post_title'   => 'RSFV Vimeo Post',
		'post_name'    => 'rsfv-vimeo-post',
		'post_content' => '<!-- wp:paragraph --><p>A post with a Vimeo featured video.</p><!-- /wp:paragraph -->',
	)
);
update_post_meta( $rsfv_embed_post, 'rsfv_source', 'embed' );
update_post_meta( $rsfv_embed_post, 'rsfv_featured_embed_video', 'https://vimeo.com/76979871' );
$rsfv_ids['rsfv-vimeo-post'] = $rsfv_embed_post;

// Pages with the block and the shortcodes.
$rsfv_ids['rsfv-block-page'] = rsfv_e2e_post(
	array(
		'post_type'    => 'page',
		'post_title'   => 'RSFV Block Page',
		'post_name'    => 'rsfv-block-page',
		'post_content' => '<!-- wp:rsfv/featured-video {"source":"post","postId":' . $rsfv_post . '} /-->',
	)
);

$rsfv_ids['rsfv-shortcode-page'] = rsfv_e2e_post(
	array(
		'post_type'    => 'page',
		'post_title'   => 'RSFV Shortcode Page',
		'post_name'    => 'rsfv-shortcode-page',
		'post_content' => '<!-- wp:shortcode -->[rsfv_by_postid post_id="' . $rsfv_embed_post . '"]<!-- /wp:shortcode -->',
	)
);

// New WooCommerce stores start in "coming soon" mode, which hides the shop from visitors.
update_option( 'woocommerce_coming_soon', 'no' );

update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();

update_option( 'rsfv_e2e_ids', $rsfv_ids );

WP_CLI::line( wp_json_encode( $rsfv_ids ) );
