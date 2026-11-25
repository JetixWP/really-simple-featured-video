<?php
/**
 * RSFV Live Preview demo content.
 *
 * Creates a small demo store: 3 WooCommerce products (self-hosted MP4,
 * YouTube, Vimeo), each with a gallery, and 2 blog posts with featured videos.
 * Meant for a fresh WordPress Playground site only. Never run it on a real site.
 *
 * Usage (Playground blueprint runPHP step, after WooCommerce and RSFV are active):
 *   require '/wordpress/wp-load.php';
 *   require '/wordpress/wp-content/rsfv-demo/import.php';
 *
 * Media is read from ./media next to this file. Safe to run twice: the second
 * run does nothing.
 *
 * @package RSFV
 */

defined( 'ABSPATH' ) || exit;

if ( get_option( 'rsfv_demo_content' ) ) {
	return;
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

/**
 * Meta keys, same values as RSFV 1.5.0 (includes/class-plugin.php).
 */
$rsfv_demo_keys = array(
	'source' => defined( 'RSFV_SOURCE_META_KEY' ) ? RSFV_SOURCE_META_KEY : 'rsfv_source',
	'video'  => defined( 'RSFV_META_KEY' ) ? RSFV_META_KEY : 'rsfv_featured_video',
	'embed'  => defined( 'RSFV_EMBED_META_KEY' ) ? RSFV_EMBED_META_KEY : 'rsfv_featured_embed_video',
	'poster' => defined( 'RSFV_POSTER_META_KEY' ) ? RSFV_POSTER_META_KEY : 'rsfv_featured_poster',
);

$rsfv_demo_media_dir = __DIR__ . '/media/';
$rsfv_demo_author    = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
$rsfv_demo_author    = $rsfv_demo_author ? (int) $rsfv_demo_author[0] : 1;
wp_set_current_user( $rsfv_demo_author );

/**
 * Add a file from ./media to the media library.
 *
 * @param string $file  File name in ./media.
 * @param string $title Attachment title and alt text.
 * @return int Attachment ID, 0 on failure.
 */
$rsfv_demo_add_media = static function ( $file, $title ) use ( $rsfv_demo_media_dir ) {
	$source = $rsfv_demo_media_dir . $file;
	if ( ! is_readable( $source ) ) {
		error_log( 'RSFV demo: missing media file ' . $file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		return 0;
	}

	// media_handle_sideload() moves the file, so hand it a copy.
	$tmp = wp_tempnam( $file );
	copy( $source, $tmp );

	$id = media_handle_sideload(
		array(
			'name'     => $file,
			'tmp_name' => $tmp,
		),
		0,
		$title
	);

	if ( is_wp_error( $id ) ) {
		error_log( 'RSFV demo: ' . $file . ': ' . $id->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		wp_delete_file( $tmp );
		return 0;
	}

	if ( 0 === strpos( (string) get_post_mime_type( $id ), 'image/' ) ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $title );
	}

	return (int) $id;
};

/**
 * Save RSFV featured video meta the same way the Featured Video box does.
 *
 * @param int    $post_id Post ID.
 * @param string $source  self or embed.
 * @param array  $args    video, poster (attachment IDs) or embed (URL).
 */
$rsfv_demo_set_video = static function ( $post_id, $source, $args ) use ( $rsfv_demo_keys ) {
	update_post_meta( $post_id, $rsfv_demo_keys['source'], $source );
	update_post_meta( $post_id, $rsfv_demo_keys['video'], isset( $args['video'] ) ? absint( $args['video'] ) : 0 );
	update_post_meta( $post_id, $rsfv_demo_keys['embed'], isset( $args['embed'] ) ? esc_url_raw( $args['embed'] ) : '' );
	update_post_meta( $post_id, $rsfv_demo_keys['poster'], isset( $args['poster'] ) ? absint( $args['poster'] ) : 0 );
};

// Site basics.
update_option( 'blogname', 'Brew & Clay' );
update_option( 'blogdescription', 'A demo store for Really Simple Featured Video' );
// set_permalink_structure() also reloads the rewrite object, so the flush at the end builds post rules.
$GLOBALS['wp_rewrite']->set_permalink_structure( '/%postname%/' );

// Media shared by several entries.
$rsfv_demo_mp4    = $rsfv_demo_add_media( 'pour-over.mp4', 'Pour-over coffee brewing' );
$rsfv_demo_poster = $rsfv_demo_add_media( 'pour-over-poster.jpg', 'Coffee dripping into a glass' );

$rsfv_demo_result = array(
	'products' => array(),
	'posts'    => array(),
);

// Make sure products and posts both have the Featured Video box (the defaults when Woo is active).
if ( class_exists( '\RSFV\Options' ) ) {
	$rsfv_demo_options    = \RSFV\Options::get_instance();
	$rsfv_demo_post_types = $rsfv_demo_options->get( 'post_types' );
	$rsfv_demo_post_types = is_array( $rsfv_demo_post_types ) ? $rsfv_demo_post_types : array();
	$rsfv_demo_post_types = array_merge(
		$rsfv_demo_post_types,
		array( 'post' => true ),
		class_exists( 'WooCommerce' ) ? array( 'product' => true ) : array()
	);
	$rsfv_demo_options->set( 'post_types', $rsfv_demo_post_types );
}

/*
 * Products.
 */
if ( class_exists( 'WooCommerce' ) && class_exists( 'WC_Product_Simple' ) ) {
	// Open the store to visitors and skip the setup wizard.
	update_option( 'woocommerce_coming_soon', 'no' );
	update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );
	update_option( 'woocommerce_task_list_hidden', 'yes' );
	update_option( 'woocommerce_show_marketplace_suggestions', 'no' );

	$rsfv_demo_term = term_exists( 'brew-gear', 'product_cat' );
	if ( ! $rsfv_demo_term ) {
		$rsfv_demo_term = wp_insert_term( 'Brew Gear', 'product_cat', array( 'slug' => 'brew-gear' ) );
	}
	$rsfv_demo_cat = is_array( $rsfv_demo_term ) ? (int) $rsfv_demo_term['term_id'] : 0;

	$rsfv_demo_note = '<h3>About this demo</h3><p>The video above sits in the product gallery as its first slide. It was set in the <strong>Featured Video</strong> box on the product edit screen: choose <em>%1$s</em>, then %2$s. The gallery images are the usual WooCommerce product image and gallery.</p>';

	$rsfv_demo_products = array(
		array(
			'name'   => 'Pour-Over Brewing Kit',
			'slug'   => 'pour-over-brewing-kit',
			'price'  => '59.00',
			'sku'    => 'BC-KIT-01',
			'short'  => 'Everything for slow coffee at home: a glass brewer, a gooseneck kettle and 100 paper filters.',
			'desc'   => '<p>The kit we would give a friend who wants to start brewing by hand. Heat the water, rinse the filter, add the coffee and pour slowly. Our brew guide on the blog walks through it step by step.</p><ul><li>Glass brewer, up to 6 cups</li><li>Gooseneck kettle, 1 l, stovetop</li><li>100 paper filters</li></ul>',
			'images' => array( 'kit-1.jpg', 'kit-2.jpg', 'kit-3.jpg' ),
			'alt'    => 'Pour-over brewing kit',
			'source' => 'self',
			'how'    => array( 'Self', 'upload an MP4 from the media library and pick a poster image' ),
			'credit' => 'Video: “Pour Over” by Lev Lazinskiy, <a href="https://commons.wikimedia.org/wiki/File:Pour_Over.ogv">Wikimedia Commons</a>, <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>, trimmed, sound removed. Photos: CC0.',
		),
		array(
			'name'   => 'Handmade Stoneware Mug',
			'slug'   => 'handmade-stoneware-mug',
			'price'  => '28.00',
			'sku'    => 'BC-MUG-01',
			'short'  => 'Wheel-thrown stoneware with a satin glaze. Holds 350 ml.',
			'desc'   => '<p>Each mug is thrown on the wheel, trimmed, and fired twice, so no two are quite the same. The wide handle fits three fingers and the thick walls keep coffee warm.</p><ul><li>350 ml / 12 oz</li><li>Microwave and dishwasher safe</li><li>Glaze varies from mug to mug</li></ul>',
			'images' => array( 'mug-1.jpg', 'mug-2.jpg', 'mug-3.jpg' ),
			'alt'    => 'Handmade stoneware mug',
			'source' => 'embed',
			'embed'  => 'https://www.youtube.com/watch?v=lJo1VZhiHSk',
			'how'    => array( 'Embed', 'paste a YouTube link' ),
			'credit' => 'Video: “Making a Drippy Slippy Mug with white slip on dark clay” by Old Forge Creations, <a href="https://www.youtube.com/watch?v=lJo1VZhiHSk">YouTube</a>, CC BY. Photos: CC0.',
		),
		array(
			'name'   => 'Ceramic Pour-Over Dripper',
			'slug'   => 'ceramic-pour-over-dripper',
			'price'  => '24.00',
			'sku'    => 'BC-DRIP-01',
			'short'  => 'A cone dripper in glazed porcelain for one or two cups. Fits standard #2 paper filters.',
			'desc'   => '<p>Our everyday dripper: a single large hole and spiral ribs keep the water moving, so a clean cup takes about three minutes. The porcelain holds heat well, so rinse it with hot water before you brew.</p><ul><li>Makes 1–2 cups</li><li>Uses #2 cone filters</li><li>Dishwasher safe</li></ul>',
			'images' => array( 'dripper-1.jpg', 'dripper-2.jpg', 'dripper-3.jpg' ),
			'alt'    => 'Ceramic pour-over dripper',
			'source' => 'embed',
			'embed'  => 'https://vimeo.com/45686616',
			'how'    => array( 'Embed', 'paste a Vimeo link' ),
			'credit' => 'Video: “Pour over coffee preparation” by matvey_p, <a href="https://vimeo.com/45686616">Vimeo</a>, <a href="https://creativecommons.org/licenses/by/3.0/">CC BY 3.0</a>. Photos: CC0.',
		),
	);

	foreach ( $rsfv_demo_products as $rsfv_demo_i => $rsfv_demo_data ) {
		$rsfv_demo_image_ids = array();
		foreach ( $rsfv_demo_data['images'] as $rsfv_demo_n => $rsfv_demo_file ) {
			$rsfv_demo_image_ids[] = $rsfv_demo_add_media( $rsfv_demo_file, $rsfv_demo_data['alt'] . ' ' . ( $rsfv_demo_n + 1 ) );
		}
		$rsfv_demo_image_ids = array_values( array_filter( $rsfv_demo_image_ids ) );

		$rsfv_demo_product = new WC_Product_Simple();
		$rsfv_demo_product->set_name( $rsfv_demo_data['name'] );
		$rsfv_demo_product->set_slug( $rsfv_demo_data['slug'] );
		$rsfv_demo_product->set_status( 'publish' );
		$rsfv_demo_product->set_catalog_visibility( 'visible' );
		$rsfv_demo_product->set_regular_price( $rsfv_demo_data['price'] );
		$rsfv_demo_product->set_sku( $rsfv_demo_data['sku'] );
		$rsfv_demo_product->set_manage_stock( false );
		$rsfv_demo_product->set_stock_status( 'instock' );
		$rsfv_demo_product->set_short_description( $rsfv_demo_data['short'] );
		$rsfv_demo_product->set_description(
			$rsfv_demo_data['desc']
			. sprintf( $rsfv_demo_note, $rsfv_demo_data['how'][0], $rsfv_demo_data['how'][1] )
			. '<p><small>' . $rsfv_demo_data['credit'] . '</small></p>'
		);
		$rsfv_demo_product->set_menu_order( $rsfv_demo_i );
		if ( $rsfv_demo_cat ) {
			$rsfv_demo_product->set_category_ids( array( $rsfv_demo_cat ) );
		}
		if ( $rsfv_demo_image_ids ) {
			$rsfv_demo_product->set_image_id( array_shift( $rsfv_demo_image_ids ) );
			$rsfv_demo_product->set_gallery_image_ids( $rsfv_demo_image_ids );
		}
		$rsfv_demo_id = $rsfv_demo_product->save();

		if ( 'self' === $rsfv_demo_data['source'] ) {
			$rsfv_demo_set_video(
				$rsfv_demo_id,
				'self',
				array(
					'video'  => $rsfv_demo_mp4,
					'poster' => $rsfv_demo_poster,
				)
			);
		} else {
			$rsfv_demo_set_video( $rsfv_demo_id, 'embed', array( 'embed' => $rsfv_demo_data['embed'] ) );
		}

		$rsfv_demo_result['products'][ $rsfv_demo_data['slug'] ] = $rsfv_demo_id;
	}
}

/*
 * Blog posts.
 */
$rsfv_demo_posts = array(
	array(
		'title'   => 'How a stoneware mug is made',
		'slug'    => 'how-a-stoneware-mug-is-made',
		'image'   => 'post-mugs.jpg',
		'alt'     => 'Two white ceramic mugs',
		'source'  => 'embed',
		'embed'   => 'https://www.youtube.com/watch?v=vwd30btYLEk',
		'date'    => '-2 days',
		'cat'     => 'Making',
		'content' => array(
			'Every mug in the shop starts as a lump of clay on the wheel. The video above follows one travel mug from centering to the finished shape.',
			'After throwing, a mug dries to leather-hard, gets trimmed and a handle, then goes through a bisque firing and a glaze firing. The whole trip takes about two weeks.',
			'<em>About this demo: the video above takes the place of the featured image. It was set in the Featured Video box in the editor sidebar, with Embed and a YouTube link.</em>',
			'<small>Video: “Throwing a Travel Mug” by Old Forge Creations, <a href="https://www.youtube.com/watch?v=vwd30btYLEk">YouTube</a>, CC BY. Photo: CC0.</small>',
		),
	),
	array(
		'title'   => 'Pour-over at home in five steps',
		'slug'    => 'pour-over-at-home-in-five-steps',
		'image'   => 'post-brew-guide.jpg',
		'alt'     => 'A glass pour-over brewer with a wooden collar',
		'source'  => 'self',
		'date'    => '-1 day',
		'cat'     => 'Brewing',
		'content' => array(
			'Good pour-over needs no fancy kit: a dripper, a paper filter, fresh coffee and a kettle.',
			'<ol><li>Rinse the filter with hot water and pour that water away.</li><li>Add 15 g of medium-fine coffee for 250 ml of water.</li><li>Pour about 40 ml of water and wait 30 seconds while the coffee blooms.</li><li>Pour the rest slowly in small circles.</li><li>Let it drain. The whole brew takes about three minutes.</li></ol>',
			'<em>About this demo: the video above takes the place of the featured image. It is a self-hosted MP4 from the media library, set in the Featured Video box with Self, plus a poster image.</em>',
			'<small>Video: “Pour Over” by Lev Lazinskiy, <a href="https://commons.wikimedia.org/wiki/File:Pour_Over.ogv">Wikimedia Commons</a>, <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>, trimmed, sound removed. Photo: CC0.</small>',
		),
	),
);

foreach ( $rsfv_demo_posts as $rsfv_demo_data ) {
	$rsfv_demo_blocks = '';
	foreach ( $rsfv_demo_data['content'] as $rsfv_demo_block ) {
		if ( 0 === strpos( $rsfv_demo_block, '<ol>' ) ) {
			$rsfv_demo_block   = str_replace( '<li>', '<!-- wp:list-item --><li>', $rsfv_demo_block );
			$rsfv_demo_block   = str_replace( '</li>', '</li><!-- /wp:list-item -->', $rsfv_demo_block );
			$rsfv_demo_blocks .= "<!-- wp:list {\"ordered\":true} -->\n" . str_replace( '<ol>', '<ol class="wp-block-list">', $rsfv_demo_block ) . "\n<!-- /wp:list -->\n\n";
		} else {
			$rsfv_demo_blocks .= "<!-- wp:paragraph -->\n<p>" . $rsfv_demo_block . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
	}

	$rsfv_demo_cat_id = term_exists( $rsfv_demo_data['cat'], 'category' );
	if ( ! $rsfv_demo_cat_id ) {
		$rsfv_demo_cat_id = wp_insert_term( $rsfv_demo_data['cat'], 'category' );
	}
	$rsfv_demo_cat_id = is_array( $rsfv_demo_cat_id ) ? (int) $rsfv_demo_cat_id['term_id'] : 0;

	$rsfv_demo_id = wp_insert_post(
		array(
			'post_title'    => $rsfv_demo_data['title'],
			'post_category' => $rsfv_demo_cat_id ? array( $rsfv_demo_cat_id ) : array(),
			'post_name'     => $rsfv_demo_data['slug'],
			'post_content'  => $rsfv_demo_blocks,
			'post_status'   => 'publish',
			'post_author'   => $rsfv_demo_author,
			'post_date'     => wp_date( 'Y-m-d H:i:s', strtotime( $rsfv_demo_data['date'] ) ),
		),
		true
	);

	if ( is_wp_error( $rsfv_demo_id ) ) {
		continue;
	}

	$rsfv_demo_thumb = $rsfv_demo_add_media( $rsfv_demo_data['image'], $rsfv_demo_data['alt'] );
	if ( $rsfv_demo_thumb ) {
		set_post_thumbnail( $rsfv_demo_id, $rsfv_demo_thumb );
	}

	if ( 'self' === $rsfv_demo_data['source'] ) {
		$rsfv_demo_set_video(
			$rsfv_demo_id,
			'self',
			array(
				'video'  => $rsfv_demo_mp4,
				'poster' => $rsfv_demo_poster,
			)
		);
	} else {
		$rsfv_demo_set_video( $rsfv_demo_id, 'embed', array( 'embed' => $rsfv_demo_data['embed'] ) );
	}

	$rsfv_demo_result['posts'][ $rsfv_demo_data['slug'] ] = $rsfv_demo_id;
}

// The default "Hello world!" post and "Sample Page" would sit between the demo entries.
$rsfv_demo_hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $rsfv_demo_hello ) {
	wp_delete_post( $rsfv_demo_hello->ID, true );
}
$rsfv_demo_sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
if ( $rsfv_demo_sample ) {
	wp_delete_post( $rsfv_demo_sample->ID, true );
}

// A short header menu for block themes (the Navigation block uses the newest menu when it has none set).
$rsfv_demo_links = array( '<!-- wp:navigation-link {"label":"Journal","url":"' . esc_url( home_url( '/' ) ) . '","kind":"custom"} /-->' );
if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
	array_unshift( $rsfv_demo_links, '<!-- wp:navigation-link {"label":"Shop","type":"page","id":' . (int) wc_get_page_id( 'shop' ) . ',"url":"' . esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ) . '","kind":"post-type"} /-->' );
	$rsfv_demo_links[] = '<!-- wp:navigation-link {"label":"Cart","type":"page","id":' . (int) wc_get_page_id( 'cart' ) . ',"url":"' . esc_url( get_permalink( wc_get_page_id( 'cart' ) ) ) . '","kind":"post-type"} /-->';
}
wp_insert_post(
	array(
		'post_type'    => 'wp_navigation',
		'post_title'   => 'Demo menu',
		'post_status'  => 'publish',
		'post_content' => implode( "\n", $rsfv_demo_links ),
	)
);

flush_rewrite_rules( false );
update_option( 'rsfv_demo_content', $rsfv_demo_result, false );
