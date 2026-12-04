<?php
/**
 * 2.1.0: VideoObject schema.
 *
 * @package RSFV
 */

use RSFV\Options;
use RSFV\Video_Schema;
use RSFV\Embeds\Meta_Cache;

/**
 * Schema tests.
 */
class Test_RSFV_Video_Schema extends RSFV_TestCase {

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();
		Options::get_instance()->set( 'post_types', array( 'post' => true ) );
		Options::get_instance()->delete( Video_Schema::OPTION );
	}

	/**
	 * Tear down.
	 */
	public function tear_down() {
		remove_all_filters( 'rsfv_output_video_schema' );
		remove_all_filters( 'rsfv_video_schema' );
		parent::tear_down();
	}

	/**
	 * Post with a YouTube video, a featured image and cached facts.
	 *
	 * @return WP_Post
	 */
	private function embed_post() {
		$post_id = self::factory()->post->create(
			array(
				'post_title'   => 'How it is made',
				'post_excerpt' => 'A short film.',
			)
		);
		$this->set_embed_video( $post_id );
		set_post_thumbnail( $post_id, self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg', $post_id ) );

		$video = Meta_Cache::current_video( $post_id );
		update_post_meta(
			$post_id,
			Meta_Cache::META,
			wp_slash(
				wp_json_encode(
					array(
						'sig'         => Meta_Cache::signature( $video ),
						'title'       => 'Big Buck Bunny',
						'duration'    => 634,
						'upload_date' => '2014-11-10T14:05:55Z',
					)
				)
			)
		);

		return get_post( $post_id );
	}

	public function test_embed_video_object() {
		$schema = Video_Schema::build( $this->embed_post() );

		$this->assertSame( 'VideoObject', $schema['@type'] );
		$this->assertSame( 'Big Buck Bunny', $schema['name'] );
		$this->assertSame( 'A short film.', $schema['description'] );
		$this->assertStringContainsString( 'canola', $schema['thumbnailUrl'] );
		$this->assertSame( 'https://www.youtube.com/embed/aqz-KE-bpKQ', strtok( $schema['embedUrl'], '?' ) );
		$this->assertSame( 'PT10M34S', $schema['duration'] );
		$this->assertSame( '2014-11-10T14:05:55+00:00', $schema['uploadDate'] );
		$this->assertArrayNotHasKey( 'contentUrl', $schema );
	}

	public function test_self_hosted_uses_content_url() {
		$post_id = self::factory()->post->create();
		$this->set_self_video( $post_id, $this->create_video_attachment( 1, $post_id ) );
		set_post_thumbnail( $post_id, self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg', $post_id ) );

		$schema = Video_Schema::build( get_post( $post_id ) );

		$this->assertStringEndsWith( 'rsfv-test.mp4', $schema['contentUrl'] );
		$this->assertArrayNotHasKey( 'embedUrl', $schema );
	}

	public function test_no_thumbnail_prints_nothing() {
		$post_id = self::factory()->post->create();
		$this->set_embed_video( $post_id );

		$this->assertNull( Video_Schema::build( get_post( $post_id ) ) );
	}

	public function test_setting_off_and_filter_skip() {
		$post = $this->embed_post();

		Options::get_instance()->set( Video_Schema::OPTION, false );
		$this->assertNull( Video_Schema::build( $post ) );

		Options::get_instance()->set( Video_Schema::OPTION, true );
		add_filter( 'rsfv_output_video_schema', '__return_false' );
		$this->assertNull( Video_Schema::build( $post ) );
	}

	public function test_password_protected_post_prints_nothing() {
		$post = $this->embed_post();
		wp_update_post(
			array(
				'ID'            => $post->ID,
				'post_password' => 'secret',
			)
		);

		$this->assertNull( Video_Schema::build( get_post( $post->ID ) ) );
	}

	public function test_iso_duration() {
		$this->assertSame( 'PT0S', Video_Schema::iso_duration( 0 ) );
		$this->assertSame( 'PT1M5S', Video_Schema::iso_duration( 65 ) );
		$this->assertSame( 'PT1H', Video_Schema::iso_duration( 3600 ) );
		$this->assertSame( 'PT1H1M1S', Video_Schema::iso_duration( 3661 ) );
	}

	public function test_output_is_one_json_ld_block() {
		$post = $this->embed_post();
		$this->go_to( get_permalink( $post ) );

		ob_start();
		Video_Schema::get_instance()->print_schema();
		$out = ob_get_clean();

		$this->assertSame( 1, substr_count( $out, 'application/ld+json' ) );
		$this->assertSame( 1, preg_match( '#<script[^>]*>(.*)</script>#s', $out, $json ) );
		$this->assertSame( 'VideoObject', json_decode( $json[1], true )['@type'] );
	}
}
