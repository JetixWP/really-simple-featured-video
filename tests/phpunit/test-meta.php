<?php
/**
 * Featured Video box: saving and reading post meta.
 *
 * @package RSFV
 */

use RSFV\Metabox;

/**
 * Meta save/read tests.
 */
class Test_RSFV_Meta extends RSFV_TestCase {

	/**
	 * Post a Featured Video box form.
	 *
	 * @param array $fields Fields.
	 * @param bool  $nonce  Whether to add a valid nonce.
	 */
	private function post_box( $fields, $nonce = true ) {
		$_POST = $fields;

		if ( $nonce ) {
			$_POST['rsfv_inner_custom_box_nonce'] = wp_create_nonce( 'rsfv_inner_custom_box' );
		}
	}

	public function test_meta_keys_are_unchanged_from_1_5_0() {
		$this->assertSame( 'rsfv_source', RSFV_SOURCE_META_KEY );
		$this->assertSame( 'rsfv_featured_video', RSFV_META_KEY );
		$this->assertSame( 'rsfv_featured_embed_video', RSFV_EMBED_META_KEY );
		$this->assertSame( 'rsfv_featured_poster', RSFV_POSTER_META_KEY );
	}

	public function test_editor_saves_embed_video() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor );
		$post_id = self::factory()->post->create( array( 'post_author' => $editor ) );

		$this->post_box(
			array(
				RSFV_SOURCE_META_KEY => 'embed',
				RSFV_EMBED_META_KEY  => 'https://vimeo.com/76979871',
			)
		);
		Metabox::get_instance()->save_video( $post_id );

		$this->assertSame( 'embed', get_post_meta( $post_id, RSFV_SOURCE_META_KEY, true ) );
		$this->assertSame( 'https://vimeo.com/76979871', get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );
	}

	public function test_editor_saves_own_self_hosted_video() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor );
		$post_id  = self::factory()->post->create( array( 'post_author' => $editor ) );
		$video_id = $this->create_video_attachment( $editor, $post_id );

		$this->post_box(
			array(
				RSFV_SOURCE_META_KEY => 'self',
				RSFV_META_KEY        => (string) $video_id,
			)
		);
		Metabox::get_instance()->save_video( $post_id );

		$this->assertSame( (string) $video_id, (string) get_post_meta( $post_id, RSFV_META_KEY, true ) );
	}

	public function test_unknown_source_is_saved_as_self() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor );
		$post_id = self::factory()->post->create( array( 'post_author' => $editor ) );

		$this->post_box( array( RSFV_SOURCE_META_KEY => 'javascript' ) );
		Metabox::get_instance()->save_video( $post_id );

		$this->assertSame( 'self', get_post_meta( $post_id, RSFV_SOURCE_META_KEY, true ) );
	}

	public function test_save_without_nonce_is_ignored() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor );
		$post_id = self::factory()->post->create( array( 'post_author' => $editor ) );

		$this->post_box( array( RSFV_EMBED_META_KEY => 'https://vimeo.com/76979871' ), false );
		Metabox::get_instance()->save_video( $post_id );

		$this->assertSame( '', get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );
	}

	public function test_save_with_bad_nonce_is_ignored() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor );
		$post_id = self::factory()->post->create( array( 'post_author' => $editor ) );

		$this->post_box( array( RSFV_EMBED_META_KEY => 'https://vimeo.com/76979871' ), false );
		$_POST['rsfv_inner_custom_box_nonce'] = 'not-a-nonce';
		Metabox::get_instance()->save_video( $post_id );

		$this->assertSame( '', get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );
	}

	public function test_user_who_cannot_edit_the_post_cannot_save() {
		$admin   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$post_id = self::factory()->post->create( array( 'post_author' => $admin ) );

		$contributor = self::factory()->user->create( array( 'role' => 'contributor' ) );
		wp_set_current_user( $contributor );

		$this->post_box( array( RSFV_EMBED_META_KEY => 'https://vimeo.com/76979871' ) );
		Metabox::get_instance()->save_video( $post_id );

		$this->assertSame( '', get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );
	}

	public function test_cannot_attach_someone_elses_private_video() {
		$admin       = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$admin_post  = self::factory()->post->create(
			array(
				'post_author' => $admin,
				'post_status' => 'private',
			)
		);
		$admin_video = $this->create_video_attachment( $admin, $admin_post );

		// A private attachment, not just one in the shared Media Library.
		wp_update_post(
			array(
				'ID'          => $admin_video,
				'post_status' => 'private',
			)
		);

		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		wp_set_current_user( $author );
		$post_id = self::factory()->post->create( array( 'post_author' => $author ) );

		$this->post_box( array( RSFV_META_KEY => (string) $admin_video ) );
		Metabox::get_instance()->save_video( $post_id );

		$this->assertSame( '', get_post_meta( $post_id, RSFV_META_KEY, true ) );
	}

	public function test_embed_url_is_sanitized() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor );
		$post_id = self::factory()->post->create( array( 'post_author' => $editor ) );

		$this->post_box( array( RSFV_EMBED_META_KEY => 'javascript:alert(1)' ) );
		Metabox::get_instance()->save_video( $post_id );

		$this->assertStringNotContainsString( 'javascript', (string) get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ) );
	}
}
