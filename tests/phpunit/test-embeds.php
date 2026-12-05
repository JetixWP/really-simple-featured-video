<?php
/**
 * 2.1.0: install state, click-to-load, consent and the meta cache.
 *
 * @package RSFV
 */

use RSFV\Install_State;
use RSFV\Options;
use RSFV\Embeds\Click_To_Load;
use RSFV\Embeds\Consent;
use RSFV\Embeds\Meta_Cache;

/**
 * Embeds tests.
 */
class Test_RSFV_Embeds extends RSFV_TestCase {

	/**
	 * Remote requests seen by the HTTP mock.
	 *
	 * @var array
	 */
	private $requests = array();

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();
		delete_option( Install_State::OPTION );
		$options = Options::get_instance();
		foreach ( array( Click_To_Load::OPTION, Consent::OPTION, 'global-aspect-ratio' ) as $key ) {
			$options->delete( $key );
		}
		Click_To_Load::reset();
		$this->requests = array();
		add_filter( 'pre_http_request', array( $this, 'mock_http' ), 10, 3 );
	}

	/**
	 * Tear down.
	 */
	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'mock_http' ), 10 );
		remove_all_filters( 'rsfv_consent_mode' );
		remove_all_filters( 'rsfv_click_to_load' );
		$dir = Meta_Cache::dir();
		if ( '' !== $dir ) {
			foreach ( (array) glob( $dir . '/*' ) as $file ) {
				wp_delete_file( $file );
			}
		}
		parent::tear_down();
	}

	/**
	 * Answer oEmbed and thumbnail requests without the network.
	 *
	 * @param false|array $pre  Short-circuit value.
	 * @param array       $args Request args.
	 * @param string      $url  URL.
	 * @return array
	 */
	public function mock_http( $pre, $args, $url ) {
		$this->requests[] = $url;

		if ( false !== strpos( $url, '/oembed' ) ) {
			return array(
				'headers'  => array(),
				'body'     => wp_json_encode(
					array(
						'title'         => 'Big Buck Bunny',
						'thumbnail_url' => 'https://i.ytimg.com/vi/aqz-KE-bpKQ/hqdefault.jpg',
						'duration'      => 65,
					)
				),
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
			);
		}

		if ( ! empty( $args['filename'] ) ) {
			copy( DIR_TESTDATA . '/images/test-image.png', $args['filename'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}

		return array(
			'headers'  => array( 'content-type' => 'image/png' ),
			'body'     => '',
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
			'filename' => $args['filename'] ?? null,
		);
	}

	/**
	 * An embed post with a YouTube video.
	 *
	 * @return int
	 */
	private function youtube_post() {
		Options::get_instance()->set( 'post_types', array( 'post' => true ) );
		$post_id = self::factory()->post->create( array( 'post_title' => 'Clip' ) );
		$this->set_embed_video( $post_id );

		return $post_id;
	}

	/**
	 * Iframe like the renderers build it.
	 *
	 * @return string
	 */
	private function iframe() {
		return '<iframe class="rsfv-video" width="100%" height="540" src="https://www.youtube.com/embed/aqz-KE-bpKQ?controls=1&amp;autoplay=0" frameborder="0" allowfullscreen loading="lazy"></iframe>';
	}

	public function test_fresh_site_gets_install_version() {
		delete_option( 'rsfv_options' );
		delete_option( 'rsfv_db_version' );

		Install_State::on_activate();

		$this->assertSame( RSFV_VERSION, Install_State::install_version() );
		$this->assertTrue( Install_State::is_new_install_since( '2.1.0' ) );
	}

	public function test_existing_site_keeps_no_install_version() {
		update_option( 'rsfv_options', array( 'post_types' => array( 'post' => true ) ) );

		Install_State::on_activate();

		$this->assertSame( '', Install_State::install_version() );
		$this->assertFalse( Install_State::is_new_install_since( '2.1.0' ) );
	}

	public function test_site_with_old_videos_but_no_options_counts_as_existing() {
		delete_option( 'rsfv_options' );
		delete_option( 'rsfv_db_version' );
		$this->set_embed_video( self::factory()->post->create() );

		Install_State::on_activate();

		$this->assertSame( '', Install_State::install_version() );
	}

	public function test_click_to_load_off_for_existing_on_for_new_installs() {
		$this->assertFalse( Click_To_Load::is_enabled() );

		add_option( Install_State::OPTION, '2.1.0' );
		$this->assertTrue( Click_To_Load::is_enabled() );

		Options::get_instance()->set( Click_To_Load::OPTION, false );
		$this->assertFalse( Click_To_Load::is_enabled(), 'A saved choice wins over the default.' );
	}

	public function test_consent_off_for_existing_on_for_new_installs() {
		$this->assertFalse( Consent::is_enabled(), 'An update must not start gating embeds.' );

		add_option( Install_State::OPTION, '2.1.0' );
		$this->assertTrue( Consent::is_enabled() );

		Options::get_instance()->set( Consent::OPTION, false );
		$this->assertFalse( Consent::is_enabled(), 'A saved choice wins over the default.' );

		delete_option( Install_State::OPTION );
		Options::get_instance()->set( Consent::OPTION, true );
		$this->assertTrue( Consent::is_enabled(), 'Existing sites can turn it on.' );
	}

	public function test_wrap_leaves_iframe_alone_when_off() {
		add_filter( 'rsfv_consent_mode', '__return_false' );

		$this->assertSame( $this->iframe(), Click_To_Load::wrap( $this->iframe(), $this->youtube_post(), 'youtube' ) );
	}

	public function test_wrap_builds_facade_without_live_iframe() {
		add_filter( 'rsfv_consent_mode', '__return_false' );
		Options::get_instance()->set( Click_To_Load::OPTION, true );

		$html = Click_To_Load::wrap( $this->iframe(), $this->youtube_post(), 'youtube' );

		$this->assertStringContainsString( 'class="rsfv-ctl no-poster"', $html, 'No cached poster yet: the box shows the host name instead.' );
		$this->assertStringContainsString( 'aspect-ratio: 16 / 9', $html );
		$this->assertStringContainsString( 'aria-label="Play video: Clip"', $html );
		$this->assertStringContainsString( '<template class="rsfv-ctl__tpl">', $html );
		$this->assertStringContainsString( 'autoplay=1', $html, 'The player autoplays after the click.' );
		$this->assertStringNotContainsString( 'loading="lazy"', $html );

		// The only iframe is inside the template, so the browser loads nothing from YouTube.
		$outside = preg_replace( '#<template.*?</template>#s', '', $html );
		$this->assertStringNotContainsString( '<iframe', $outside );
		$this->assertStringContainsString( '<style id="rsfv-embeds-css">', $html );
	}

	public function test_css_prints_once_per_page() {
		add_filter( 'rsfv_consent_mode', '__return_false' );
		Options::get_instance()->set( Click_To_Load::OPTION, true );
		$post_id = $this->youtube_post();

		$first  = Click_To_Load::wrap( $this->iframe(), $post_id, 'youtube' );
		$second = Click_To_Load::wrap( $this->iframe(), $post_id, 'youtube' );

		$this->assertStringContainsString( 'rsfv-embeds-css', $first );
		$this->assertStringNotContainsString( 'rsfv-embeds-css', $second );
	}

	public function test_autoplay_and_hover_render_directly() {
		add_filter( 'rsfv_consent_mode', '__return_false' );
		Options::get_instance()->set( Click_To_Load::OPTION, true );
		$post_id = $this->youtube_post();

		$this->assertSame( $this->iframe(), Click_To_Load::wrap( $this->iframe(), $post_id, 'youtube', array( 'autoplay' => true ) ) );
		$this->assertSame( $this->iframe(), Click_To_Load::wrap( $this->iframe(), $post_id, 'youtube', array( 'hover' => true ) ) );
	}

	public function test_ratio_follows_aspect_preset() {
		Options::get_instance()->set( 'global-aspect-ratio', 'nine-sixteen' );
		$this->assertSame( '9 / 16', Click_To_Load::ratio() );

		Options::get_instance()->set( 'global-aspect-ratio', 'default' );
		$this->assertSame( '16 / 9', Click_To_Load::ratio() );
	}

	public function test_autoplay_param_per_host() {
		$this->assertStringContainsString( 'autoPlay=true', Click_To_Load::autoplay_src( 'https://fast.wistia.net/embed/iframe/abc', 'wistia' ) );
		$this->assertStringContainsString( 'autoplay=true', Click_To_Load::autoplay_src( 'https://iframe.mediadelivery.net/embed/1/abc', 'bunny' ) );
		$this->assertStringContainsString( 'autoplay=1', Click_To_Load::autoplay_src( 'https://player.vimeo.com/video/1', 'vimeo' ) );
	}

	public function test_consent_mode_needs_the_consent_api() {
		$this->assertSame( function_exists( 'wp_has_consent' ), Consent::is_active() );

		add_filter( 'rsfv_consent_mode', '__return_true' );
		$html = Click_To_Load::wrap( $this->iframe(), $this->youtube_post(), 'youtube' );

		$this->assertStringContainsString( 'rsfv-ctl--consent', $html );
		$this->assertStringContainsString( 'data-rsfv-after="direct"', $html, 'With click-to-load off, consent loads the player directly.' );
		$this->assertStringContainsString( 'Load video', $html );
	}

	public function test_meta_cache_fetches_oembed_and_saves_local_poster() {
		Options::get_instance()->set( Click_To_Load::OPTION, true );
		$post_id = $this->youtube_post();

		Meta_Cache::get_instance()->refresh( $post_id );
		$cache = Meta_Cache::get( $post_id );

		$this->assertSame( 'Big Buck Bunny', $cache['title'] );
		$this->assertSame( 65, (int) $cache['duration'] );
		$this->assertStringStartsWith( 'rsfv-posters/' . $post_id . '-', $cache['poster'] );

		$poster = Meta_Cache::poster( $post_id );
		$this->assertStringContainsString( '/uploads/rsfv-posters/', $poster['url'], 'Visitors get a local poster, never the host URL.' );
		$this->assertStringNotContainsString( 'ytimg', $poster['url'] );
	}

	public function test_meta_cache_skips_remote_calls_when_unchanged() {
		Options::get_instance()->set( Click_To_Load::OPTION, true );
		$post_id = $this->youtube_post();

		Meta_Cache::get_instance()->refresh( $post_id );
		$calls = count( $this->requests );
		Meta_Cache::get_instance()->refresh( $post_id );

		$this->assertSame( $calls, count( $this->requests ) );
	}

	public function test_get_or_schedule_never_fetches() {
		Options::get_instance()->set( Click_To_Load::OPTION, true );
		$post_id        = $this->youtube_post();
		$this->requests = array();
		delete_post_meta( $post_id, Meta_Cache::META );

		$this->assertNull( Meta_Cache::get_or_schedule( $post_id ) );
		$this->assertSame( array(), $this->requests );
		$this->assertNotFalse( wp_next_scheduled( Meta_Cache::CRON, array( $post_id ) ) );
	}

	public function test_poster_file_is_removed_with_the_video_and_the_post() {
		Options::get_instance()->set( Click_To_Load::OPTION, true );
		$post_id = $this->youtube_post();
		Meta_Cache::get_instance()->refresh( $post_id );
		$file = trailingslashit( wp_upload_dir()['basedir'] ) . Meta_Cache::get( $post_id )['poster'];
		$this->assertFileExists( $file );

		delete_post_meta( $post_id, RSFV_EMBED_META_KEY );
		Meta_Cache::get_instance()->refresh( $post_id );
		$this->assertFileDoesNotExist( $file );
		$this->assertSame( '', get_post_meta( $post_id, Meta_Cache::META, true ) );

		$this->set_embed_video( $post_id );
		Meta_Cache::get_instance()->refresh( $post_id );
		$file = trailingslashit( wp_upload_dir()['basedir'] ) . Meta_Cache::get( $post_id )['poster'];
		wp_delete_post( $post_id, true );
		$this->assertFileDoesNotExist( $file );
	}

	public function test_delete_file_stays_inside_posters_folder() {
		$outside = trailingslashit( wp_upload_dir()['basedir'] ) . 'rsfv-keep-me.txt';
		file_put_contents( $outside, 'x' ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		Meta_Cache::delete_file( 'rsfv-posters/../rsfv-keep-me.txt' );

		$this->assertFileExists( $outside );
		wp_delete_file( $outside );
	}

	public function test_card_shows_once_for_existing_sites_with_embeds() {
		$this->youtube_post();
		delete_transient( \RSFV\Embeds\Embeds_Card::TRANSIENT );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$this->assertTrue( \RSFV\Embeds\Embeds_Card::is_visible() );

		Options::get_instance()->set( Click_To_Load::OPTION, false );
		$this->assertFalse( \RSFV\Embeds\Embeds_Card::is_visible(), 'Hidden once a choice is saved.' );

		Options::get_instance()->delete( Click_To_Load::OPTION );
		add_option( Install_State::OPTION, '2.1.0' );
		$this->assertFalse( \RSFV\Embeds\Embeds_Card::is_visible(), 'New installs have it on already.' );

		delete_option( Install_State::OPTION );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertFalse( \RSFV\Embeds\Embeds_Card::is_visible(), 'Only people who can change settings.' );
	}

	public function test_card_hidden_without_embed_posts() {
		delete_transient( \RSFV\Embeds\Embeds_Card::TRANSIENT );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$this->assertFalse( \RSFV\Embeds\Embeds_Card::is_visible() );
	}
}
