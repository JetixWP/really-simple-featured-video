<?php
/**
 * Shared helpers for RSFV tests.
 *
 * @package RSFV
 */

/**
 * Base test case.
 */
abstract class RSFV_TestCase extends WP_UnitTestCase {
	/**
	 * Saved $_POST.
	 *
	 * @var array
	 */
	private $saved_post = array();

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();
		$this->saved_post = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Tear down.
	 */
	public function tear_down() {
		$_POST = $this->saved_post;
		unset( $GLOBALS['_updated_user_settings'] );
		parent::tear_down();
	}

	/**
	 * Create a video attachment owned by a user.
	 *
	 * @param int $author User ID.
	 * @param int $parent_id Parent post ID.
	 *
	 * @return int Attachment ID.
	 */
	protected function create_video_attachment( $author, $parent_id = 0 ) {
		return self::factory()->attachment->create(
			array(
				'post_author'    => $author,
				'post_parent'    => $parent_id,
				'post_mime_type' => 'video/mp4',
				'post_status'    => 'inherit',
				'file'           => '2026/11/rsfv-test.mp4',
				'guid'           => 'http://example.org/wp-content/uploads/2026/11/rsfv-test.mp4',
			)
		);
	}

	/**
	 * Give a post an embed featured video.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $url     Embed URL.
	 */
	protected function set_embed_video( $post_id, $url = 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' ) {
		update_post_meta( $post_id, RSFV_SOURCE_META_KEY, 'embed' );
		update_post_meta( $post_id, RSFV_EMBED_META_KEY, $url );
	}

	/**
	 * Give a post a self-hosted featured video.
	 *
	 * @param int $post_id       Post ID.
	 * @param int $attachment_id Attachment ID.
	 */
	protected function set_self_video( $post_id, $attachment_id ) {
		update_post_meta( $post_id, RSFV_SOURCE_META_KEY, 'self' );
		update_post_meta( $post_id, RSFV_META_KEY, $attachment_id );
	}
}
