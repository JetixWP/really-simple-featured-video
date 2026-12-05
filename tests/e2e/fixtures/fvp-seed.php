<?php
/**
 * Test data for the Featured Video Plus importer: posts with `_fvp_video` in FVP 2.x format.
 *
 * Run: wp eval-file tests/e2e/fixtures/fvp-seed.php
 * Re-running removes the previous set first. Prints "slug id" lines.
 *
 * @package RSFV
 */

defined( 'ABSPATH' ) || exit;

foreach ( get_posts(
	array(
		'post_type'      => array( 'post', 'page' ),
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'meta_key'       => '_rsfv_fvp_fixture', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key
		'fields'         => 'ids',
	)
) as $old_id ) {
	wp_delete_post( $old_id, true );
}

$video = get_posts(
	array(
		'post_type'      => 'attachment',
		'post_mime_type' => 'video',
		'posts_per_page' => 1,
		'fields'         => 'ids',
	)
);
$video = $video ? (int) $video[0] : 0;

$fixtures = array(
	'fvp-youtube'       => array(
		'type' => 'post',
		'fvp'  => array(
			'full'     => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
			'provider' => 'youtube',
			'id'       => null,
			'valid'    => true,
		),
	),
	'fvp-vimeo'         => array(
		'type' => 'post',
		'fvp'  => array(
			'full'     => 'https://vimeo.com/76979871',
			'provider' => 'vimeo',
			'id'       => null,
			'valid'    => true,
		),
	),
	'fvp-local'         => array(
		'type' => 'post',
		'fvp'  => array(
			'full'     => $video ? wp_get_attachment_url( $video ) : 'http://example.test/missing.mp4',
			'provider' => 'local',
			'id'       => $video ? $video : null,
			'valid'    => true,
		),
	),
	'fvp-local-missing' => array(
		'type' => 'post',
		'fvp'  => array(
			'full'     => 'http://example.test/wp-content/uploads/gone.mp4',
			'provider' => 'local',
			'id'       => null,
			'valid'    => true,
		),
	),
	'fvp-raw'           => array(
		'type' => 'post',
		'fvp'  => array(
			'full'     => '<iframe src="https://example.test/player"></iframe>',
			'provider' => 'raw',
			'id'       => null,
			'valid'    => true,
		),
	),
	'fvp-invalid'       => array(
		'type' => 'post',
		'fvp'  => array(
			'full'     => 'https://www.youtube.com/watch?v=',
			'provider' => 'youtube',
			'id'       => null,
			'valid'    => false,
		),
	),
	'fvp-has-rsfv'      => array(
		'type' => 'post',
		'fvp'  => array(
			'full'     => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
			'provider' => 'youtube',
			'id'       => null,
			'valid'    => true,
		),
		'rsfv' => 'https://vimeo.com/76979871',
	),
	'fvp-page'          => array(
		'type' => 'page',
		'fvp'  => array(
			'full'     => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
			'provider' => 'youtube',
			'id'       => null,
			'valid'    => true,
		),
	),
);

foreach ( $fixtures as $slug => $fixture ) {
	$fixture_id = wp_insert_post(
		array(
			'post_type'   => $fixture['type'],
			'post_status' => 'publish',
			'post_title'  => ucwords( str_replace( '-', ' ', $slug ) ),
			'post_name'   => $slug,
		)
	);

	update_post_meta( $fixture_id, '_fvp_video', $fixture['fvp'] );
	update_post_meta( $fixture_id, '_rsfv_fvp_fixture', 1 );

	if ( ! empty( $fixture['rsfv'] ) ) {
		update_post_meta( $fixture_id, RSFV_SOURCE_META_KEY, 'embed' );
		update_post_meta( $fixture_id, RSFV_EMBED_META_KEY, $fixture['rsfv'] );
	}

	echo esc_html( $slug . ' ' . $fixture_id ) . "\n";
}
