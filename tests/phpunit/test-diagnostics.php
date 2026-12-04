<?php
/**
 * Render diagnostics in the admin bar (2.0.0).
 *
 * @package RSFV
 */

use RSFV\Diagnostics;
use RSFV\Options;
use RSFV\Product_Video\Position;

/**
 * Diagnostics tests.
 */
class Test_RSFV_Diagnostics extends RSFV_TestCase {

	/**
	 * Post with a self-hosted video.
	 *
	 * @var int
	 */
	private $post;

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();

		$this->post = self::factory()->post->create(
			array(
				'meta_input' => array(
					RSFV_SOURCE_META_KEY => 'self',
					RSFV_META_KEY        => self::factory()->attachment->create( array( 'post_mime_type' => 'video/mp4' ) ),
				),
			)
		);

		Options::get_instance()->set( 'post_types', array( 'post' => true ) );
		show_admin_bar( true );
	}

	/**
	 * Tear down.
	 */
	public function tear_down() {
		Options::get_instance()->delete( 'post_types' );
		Options::get_instance()->delete( 'blog_single_visibility' );
		Options::get_instance()->delete( Position::OPTION );
		show_admin_bar( false );
		parent::tear_down();
	}

	/**
	 * Case type for a URL as a given user.
	 *
	 * @param string $url  URL.
	 * @param int    $user User ID, 0 for a visitor.
	 * @return string|null
	 */
	private function case_for( $url, $user ) {
		wp_set_current_user( $user );
		$this->go_to( $url );
		Diagnostics::get_instance()->reset();
		$case = Diagnostics::get_instance()->get_case();

		return $case ? $case['type'] : null;
	}

	public function test_editor_gets_the_browser_check_on_a_post_with_a_video() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		$this->assertSame( 'not_shown', $this->case_for( get_permalink( $this->post ), $editor ) );

		Diagnostics::get_instance()->enqueue();
		$this->assertTrue( wp_script_is( Diagnostics::HANDLE, 'enqueued' ) );
		$this->assertStringContainsString( 'rsfv-diag-hidden', implode( '', wp_scripts()->get_data( Diagnostics::HANDLE, 'after' ) ) );
		wp_dequeue_script( Diagnostics::HANDLE );
		wp_dequeue_style( Diagnostics::HANDLE );
	}

	public function test_visitors_and_users_who_cannot_edit_get_nothing() {
		$this->assertNull( $this->case_for( get_permalink( $this->post ), 0 ) );

		$subscriber = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$this->assertNull( $this->case_for( get_permalink( $this->post ), $subscriber ) );

		Diagnostics::get_instance()->enqueue();
		$this->assertFalse( wp_script_is( Diagnostics::HANDLE, 'enqueued' ) );
	}

	public function test_posts_without_a_video_and_archives_get_nothing() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		$plain  = self::factory()->post->create();

		$this->assertNull( $this->case_for( get_permalink( $plain ), $editor ) );
		$this->assertNull( $this->case_for( home_url( '/' ), $editor ) );
	}

	public function test_post_type_off_is_reported_server_side() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		$page   = self::factory()->post->create(
			array(
				'post_type'  => 'page',
				'meta_input' => array(
					RSFV_SOURCE_META_KEY => 'embed',
					RSFV_EMBED_META_KEY  => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
				),
			)
		);

		$this->assertSame( 'post_type_off', $this->case_for( get_permalink( $page ), $editor ) );
	}

	public function test_single_posts_turned_off_by_the_merchant_are_not_a_fault() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		Options::get_instance()->set( 'blog_single_visibility', false );

		$this->assertNull( $this->case_for( get_permalink( $this->post ), $editor ) );
	}

	public function test_filter_turns_it_off() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		add_filter( 'rsfv_render_diagnostics', '__return_false' );

		$this->assertNull( $this->case_for( get_permalink( $this->post ), $editor ) );
		remove_filter( 'rsfv_render_diagnostics', '__return_false' );
	}

	public function test_admin_bar_nodes_for_the_browser_check() {
		require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		$this->case_for( get_permalink( $this->post ), $editor );

		$bar = new WP_Admin_Bar();
		Diagnostics::get_instance()->add_node( $bar );
		$node = $bar->get_node( Diagnostics::NODE );

		$this->assertNotNull( $node );
		$this->assertStringContainsString( 'rsfv-diag-hidden', $node->meta['class'] );
		$this->assertStringContainsString( 'Featured video not shown', $node->title );
		$this->assertStringContainsString( 'tab=help#rsfv-not-shown', $bar->get_node( Diagnostics::NODE . '-help' )->href );
		$this->assertSame( Diagnostics::FORUM_URL, $bar->get_node( Diagnostics::NODE . '-forum' )->href );
	}

	public function test_position_case_when_the_engine_keeps_the_video_first() {
		if ( ! class_exists( 'WC_Product_Simple' ) || defined( 'RSFV_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'Needs WooCommerce without PRO.' );
		}

		$editor  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$product = new WC_Product_Simple();
		$product->set_name( 'RSFV diag product' );
		$product->set_status( 'publish' );
		$product->save();
		update_post_meta( $product->get_id(), RSFV_META_KEY, self::factory()->attachment->create( array( 'post_mime_type' => 'video/mp4' ) ) );
		Options::get_instance()->set( 'post_types', array( 'product' => true ) );
		Options::get_instance()->set( Position::OPTION, 'last' );

		$blocksy = static function () {
			return 'blocksy';
		};
		add_filter( 'template', $blocksy );

		$this->assertSame( 'position', $this->case_for( get_permalink( $product->get_id() ), $editor ) );

		Options::get_instance()->set( Position::OPTION, 'first' );
		$this->assertSame( 'not_shown', $this->case_for( get_permalink( $product->get_id() ), $editor ) );

		remove_filter( 'template', $blocksy );
	}
}
