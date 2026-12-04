<?php
/**
 * Shortcode and block output.
 *
 * @package RSFV
 */

/**
 * Render tests.
 */
class Test_RSFV_Render extends RSFV_TestCase {

	/**
	 * Admin user ID.
	 *
	 * @var int
	 */
	private $admin;

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();
		$this->admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
	}

	public function test_rsfv_shortcode_shows_embed_of_current_post() {
		$post_id = self::factory()->post->create( array( 'post_author' => $this->admin ) );
		$this->set_embed_video( $post_id );

		$this->go_to( get_permalink( $post_id ) );
		$GLOBALS['post'] = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $GLOBALS['post'] );

		$html = do_shortcode( '[rsfv]' );

		$this->assertStringContainsString( '<iframe', $html );
		$this->assertStringContainsString( 'aqz-KE-bpKQ', $html );
		$this->assertStringContainsString( 'rsfv-video', $html );
	}

	public function test_rsfv_shortcode_shows_self_hosted_video() {
		$post_id  = self::factory()->post->create( array( 'post_author' => $this->admin ) );
		$video_id = $this->create_video_attachment( $this->admin, $post_id );
		$this->set_self_video( $post_id, $video_id );

		$this->go_to( get_permalink( $post_id ) );
		$GLOBALS['post'] = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $GLOBALS['post'] );

		$html = do_shortcode( '[rsfv]' );

		$this->assertStringContainsString( '<video', $html );
		$this->assertStringContainsString( 'rsfv-test.mp4', $html );
	}

	public function test_rsfv_shortcode_without_post_is_empty() {
		unset( $GLOBALS['post'] );
		$this->assertSame( '', do_shortcode( '[rsfv]' ) );
	}

	public function test_rsfv_by_postid_needs_a_post_id() {
		$this->assertSame( 'Please add a post id!', do_shortcode( '[rsfv_by_postid]' ) );
	}

	public function test_rsfv_by_postid_shows_public_post() {
		$post_id = self::factory()->post->create( array( 'post_author' => $this->admin ) );
		$this->set_embed_video( $post_id );

		wp_set_current_user( 0 );
		$html = do_shortcode( '[rsfv_by_postid post_id="' . $post_id . '"]' );

		$this->assertStringContainsString( 'aqz-KE-bpKQ', $html );
	}

	public function test_rsfv_by_postid_hides_private_post_from_visitors() {
		$post_id = self::factory()->post->create(
			array(
				'post_author' => $this->admin,
				'post_status' => 'private',
			)
		);
		$this->set_embed_video( $post_id );

		wp_set_current_user( 0 );
		$this->assertStringNotContainsString( 'aqz-KE-bpKQ', do_shortcode( '[rsfv_by_postid post_id="' . $post_id . '"]' ) );

		wp_set_current_user( $this->admin );
		$this->assertStringContainsString( 'aqz-KE-bpKQ', do_shortcode( '[rsfv_by_postid post_id="' . $post_id . '"]' ) );
	}

	public function test_shortcode_attributes_override_controls() {
		$post_id  = self::factory()->post->create( array( 'post_author' => $this->admin ) );
		$video_id = $this->create_video_attachment( $this->admin, $post_id );
		$this->set_self_video( $post_id, $video_id );

		$html = do_shortcode( '[rsfv_by_postid post_id="' . $post_id . '" autoplay="1" mute="1"]' );

		$this->assertMatchesRegularExpression( '/<video[^>]*\sautoplay/', $html );
		$this->assertMatchesRegularExpression( '/<video[^>]*\smuted/', $html );
	}

	public function test_block_is_registered() {
		$this->assertTrue( WP_Block_Type_Registry::get_instance()->is_registered( 'rsfv/featured-video' ) );
	}

	public function test_block_renders_video_of_picked_post() {
		$post_id = self::factory()->post->create( array( 'post_author' => $this->admin ) );
		$this->set_embed_video( $post_id );

		$html = do_blocks( '<!-- wp:rsfv/featured-video {"source":"post","postId":' . $post_id . '} /-->' );

		$this->assertStringContainsString( 'wp-block-rsfv-featured-video', $html );
		$this->assertStringContainsString( 'aqz-KE-bpKQ', $html );
	}

	public function test_block_renders_nothing_without_video() {
		$post_id = self::factory()->post->create( array( 'post_author' => $this->admin ) );

		$html = do_blocks( '<!-- wp:rsfv/featured-video {"source":"post","postId":' . $post_id . '} /-->' );

		$this->assertSame( '', trim( $html ) );
	}

	public function test_block_falls_back_to_featured_image() {
		$post_id  = self::factory()->post->create( array( 'post_author' => $this->admin ) );
		$image_id = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg', $post_id );
		set_post_thumbnail( $post_id, $image_id );

		$html = do_blocks( '<!-- wp:rsfv/featured-video {"source":"post","postId":' . $post_id . ',"fallback":"image"} /-->' );

		$this->assertStringContainsString( 'rsfv-block-fallback-image', $html );
	}

	public function test_block_hides_private_post_from_visitors() {
		$post_id = self::factory()->post->create(
			array(
				'post_author' => $this->admin,
				'post_status' => 'private',
			)
		);
		$this->set_embed_video( $post_id );

		wp_set_current_user( 0 );
		$html = do_blocks( '<!-- wp:rsfv/featured-video {"source":"post","postId":' . $post_id . '} /-->' );

		$this->assertStringNotContainsString( 'aqz-KE-bpKQ', $html );
	}
}
