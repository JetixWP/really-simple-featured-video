<?php
/**
 * 2.1.0: Featured Video Plus importer.
 *
 * @package RSFV
 */

use RSFV\Options;
use RSFV\Tools\FVP_Import;

/**
 * Importer tests.
 */
class Test_RSFV_FVP_Import extends RSFV_TestCase {

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();
		Options::get_instance()->set( 'post_types', array( 'post' => true ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
	}

	/**
	 * Post with FVP data.
	 *
	 * @param array  $fvp  `_fvp_video` value.
	 * @param string $type Post type.
	 * @return int
	 */
	private function fvp_post( $fvp, $type = 'post' ) {
		$post_id = self::factory()->post->create( array( 'post_type' => $type ) );
		update_post_meta( $post_id, FVP_Import::FVP_META, $fvp );

		return $post_id;
	}

	/**
	 * FVP YouTube data.
	 *
	 * @return array
	 */
	private function youtube() {
		return array(
			'full'     => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
			'provider' => 'youtube',
			'id'       => null,
			'valid'    => true,
		);
	}

	public function test_classify_ready_embed_and_self() {
		$embed = FVP_Import::classify( $this->fvp_post( $this->youtube() ) );
		$this->assertSame( 'ready', $embed['status'] );
		$this->assertSame( 'embed', $embed['set'] );

		$attachment = $this->create_video_attachment( 1 );
		$self       = FVP_Import::classify(
			$this->fvp_post(
				array(
					'full'     => wp_get_attachment_url( $attachment ),
					'provider' => 'local',
					'id'       => $attachment,
				)
			)
		);
		$this->assertSame( 'ready', $self['status'] );
		$this->assertSame( 'self', $self['set'] );
	}

	public function test_classify_reasons() {
		$missing = FVP_Import::classify(
			$this->fvp_post(
				array(
					'full'     => 'http://example.org/gone.mp4',
					'provider' => 'local',
					'id'       => null,
				)
			)
		);
		$raw     = FVP_Import::classify(
			$this->fvp_post(
				array(
					'full'     => '<iframe></iframe>',
					'provider' => 'raw',
				)
			)
		);
		$invalid = FVP_Import::classify( $this->fvp_post( array_merge( $this->youtube(), array( 'valid' => false ) ) ) );
		$other   = FVP_Import::classify(
			$this->fvp_post(
				array(
					'full'     => 'https://www.ted.com/talks/x',
					'provider' => 'ted',
				)
			)
		);
		$page    = FVP_Import::classify( $this->fvp_post( $this->youtube(), 'page' ) );

		foreach ( array( $missing, $raw, $invalid, $other, $page ) as $row ) {
			$this->assertSame( 'cant', $row['status'] );
			$this->assertNotSame( '', $row['reason'] );
		}
	}

	public function test_posts_with_rsfv_video_are_skipped_and_untouched() {
		$post_id = $this->fvp_post( $this->youtube() );
		$this->set_embed_video( $post_id, 'https://vimeo.com/76979871' );

		$this->assertSame( 'skipped', FVP_Import::classify( $post_id )['status'] );
		FVP_Import::import_one( $post_id );

		$this->assertSame( 'https://vimeo.com/76979871', get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );
		$this->assertSame( '', get_post_meta( $post_id, FVP_Import::MARK, true ) );
	}

	public function test_import_writes_keys_and_mark_and_keeps_fvp_data() {
		$post_id = $this->fvp_post( $this->youtube() );

		$row  = FVP_Import::import_one( $post_id );
		$mark = json_decode( get_post_meta( $post_id, FVP_Import::MARK, true ), true );

		$this->assertSame( 'imported', $row['status'] );
		$this->assertSame( 'embed', get_post_meta( $post_id, RSFV_SOURCE_META_KEY, true ) );
		$this->assertSame( 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );
		$this->assertSame( 'fvp', $mark['from'] );
		$this->assertSame( FVP_Import::current_hash( $post_id ), $mark['hash'] );
		$this->assertSame( $this->youtube(), get_post_meta( $post_id, FVP_Import::FVP_META, true ) );
	}

	public function test_undo_removes_unchanged_and_keeps_edited() {
		$same   = $this->fvp_post( $this->youtube() );
		$edited = $this->fvp_post( $this->youtube() );
		FVP_Import::import_one( $same );
		FVP_Import::import_one( $edited );
		update_post_meta( $edited, RSFV_EMBED_META_KEY, 'https://vimeo.com/1084537' );

		$this->assertSame( 'removed', FVP_Import::undo_one( $same ) );
		$this->assertSame( 'kept', FVP_Import::undo_one( $edited ) );

		$this->assertSame( '', get_post_meta( $same, RSFV_SOURCE_META_KEY, true ) );
		$this->assertSame( '', get_post_meta( $same, FVP_Import::MARK, true ) );
		$this->assertSame( 'https://vimeo.com/1084537', get_post_meta( $edited, RSFV_EMBED_META_KEY, true ) );
	}

	public function test_undo_ignores_posts_not_imported() {
		$post_id = self::factory()->post->create();
		$this->set_embed_video( $post_id );

		$this->assertSame( 'skipped', FVP_Import::undo_one( $post_id ) );
		$this->assertSame( 'embed', get_post_meta( $post_id, RSFV_SOURCE_META_KEY, true ) );
	}

	public function test_rest_routes_need_edit_others_posts() {
		do_action( 'rest_api_init' );
		$this->fvp_post( $this->youtube() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		$this->assertSame( 403, rest_do_request( new WP_REST_Request( 'GET', '/rsfv/v1/fvp/summary' ) )->get_status() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$response = rest_do_request( new WP_REST_Request( 'GET', '/rsfv/v1/fvp/summary' ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 1, $response->get_data()['total'] );
	}

	public function test_check_is_batched() {
		do_action( 'rest_api_init' );
		for ( $i = 0; $i < FVP_Import::BATCH + 2; $i++ ) {
			$this->fvp_post( $this->youtube() );
		}

		$first  = rest_do_request( new WP_REST_Request( 'GET', '/rsfv/v1/fvp/check' ) )->get_data();
		$second = new WP_REST_Request( 'GET', '/rsfv/v1/fvp/check' );
		$second->set_param( 'after', $first['next'] );
		$second = rest_do_request( $second )->get_data();

		$this->assertCount( FVP_Import::BATCH, $first['rows'] );
		$this->assertFalse( $first['done'] );
		$this->assertCount( 2, $second['rows'] );
		$this->assertTrue( $second['done'] );
	}
}
