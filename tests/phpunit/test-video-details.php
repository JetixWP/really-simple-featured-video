<?php
/**
 * Video details for search and "Write video details" (2.1.0).
 *
 * @package RSFV
 */

use RSFV\Abilities;
use RSFV\Embeds\Meta_Cache;
use RSFV\Metabox;
use RSFV\Options;
use RSFV\Video_Details;
use RSFV\Video_Schema;

/**
 * Video details tests.
 */
class Test_RSFV_Video_Details extends RSFV_TestCase {

	/**
	 * Editor user.
	 *
	 * @var int
	 */
	private $editor;

	/**
	 * Post with a YouTube video, a thumbnail and cached facts.
	 *
	 * @var int
	 */
	private $post;

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();
		// Core's tear_down unregisters every meta key; register ours again as init would.
		Video_Details::get_instance()->register_meta();
		Options::get_instance()->set( 'post_types', array( 'post' => true ) );
		Options::get_instance()->delete( Video_Schema::OPTION );

		$this->editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		$this->post   = self::factory()->post->create(
			array(
				'post_title'   => 'How it is made',
				'post_excerpt' => 'A short film.',
				'post_author'  => $this->editor,
			)
		);
		$this->set_embed_video( $this->post );
		set_post_thumbnail( $this->post, self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg', $this->post ) );

		$video = Meta_Cache::current_video( $this->post );
		update_post_meta(
			$this->post,
			Meta_Cache::META,
			wp_slash(
				wp_json_encode(
					array(
						'sig'   => Meta_Cache::signature( $video ),
						'title' => 'Big Buck Bunny',
					)
				)
			)
		);
	}

	/**
	 * Tear down.
	 */
	public function tear_down() {
		remove_all_filters( 'rsfv_write_video_details_available' );
		remove_all_filters( 'rsfv_write_video_details_pre_draft' );
		remove_all_filters( 'wp_supports_ai' );
		Options::get_instance()->delete( 'post_types' );
		Options::get_instance()->delete( Video_Schema::OPTION );
		parent::tear_down();
	}

	/**
	 * Render the box section as the editor.
	 *
	 * @return string
	 */
	private function section() {
		wp_set_current_user( $this->editor );
		ob_start();
		Video_Details::get_instance()->render_section( get_post( $this->post ) );
		return (string) ob_get_clean();
	}

	/**
	 * Run the draft route.
	 *
	 * @param int   $user User ID.
	 * @param array $body Body.
	 * @return WP_REST_Response
	 */
	private function draft( $user, $body = array() ) {
		wp_set_current_user( $user );
		$request = new WP_REST_Request( 'POST', '/rsfv/v1/video-details/draft' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( array( 'post_id' => $this->post ) + $body ) );
		return rest_get_server()->dispatch( $request );
	}

	/**
	 * Save the box as the editor.
	 *
	 * @param array $fields Posted fields.
	 */
	private function save_box( $fields ) {
		wp_set_current_user( $this->editor );
		$_POST = array_merge(
			array( 'rsfv_inner_custom_box_nonce' => wp_create_nonce( 'rsfv_inner_custom_box' ) ),
			wp_slash( $fields )
		);
		Metabox::get_instance()->save_video( $this->post );
	}

	public function test_meta_is_registered_for_rest_with_edit_post_auth() {
		$this->assertSame( 10, has_action( 'init', array( Video_Details::get_instance(), 'register_meta' ) ) );
		$keys = get_registered_meta_keys( 'post', '' );

		foreach ( array( Video_Details::NAME_KEY, Video_Details::DESCRIPTION_KEY ) as $key ) {
			$this->assertArrayHasKey( $key, $keys );
			$this->assertSame( 'string', $keys[ $key ]['type'] );
			$this->assertTrue( $keys[ $key ]['show_in_rest'] );
		}

		$subscriber = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$this->assertTrue( user_can( $this->editor, 'edit_post_meta', $this->post, Video_Details::NAME_KEY ) );
		$this->assertFalse( user_can( $subscriber, 'edit_post_meta', $this->post, Video_Details::NAME_KEY ) );

		$this->assertSame( 'Clean title', sanitize_meta( Video_Details::NAME_KEY, "<b>Clean</b>\n title", 'post' ) );
		$this->assertSame( "Line one\nLine two", sanitize_meta( Video_Details::DESCRIPTION_KEY, "<i>Line one</i>\nLine two", 'post' ) );
	}

	public function test_fields_save_and_load_through_the_box() {
		$this->save_box(
			array(
				Video_Details::NAME_KEY        => 'Bunny <script>x</script>wakes up',
				Video_Details::DESCRIPTION_KEY => "A rabbit wakes up.\nThen he stretches.",
			)
		);

		$this->assertSame( 'Bunny wakes up', get_post_meta( $this->post, Video_Details::NAME_KEY, true ) );
		$this->assertSame( "A rabbit wakes up.\nThen he stretches.", get_post_meta( $this->post, Video_Details::DESCRIPTION_KEY, true ) );

		$html = $this->section();
		$this->assertStringContainsString( 'value="Bunny wakes up"', $html );
		$this->assertStringContainsString( "A rabbit wakes up.\nThen he stretches.</textarea>", $html );

		// Emptying a field deletes it; a box without the fields (section hidden) leaves them alone.
		$this->save_box( array( Video_Details::NAME_KEY => '' ) );
		$this->assertSame( '', get_post_meta( $this->post, Video_Details::NAME_KEY, true ) );
		$this->assertFalse( metadata_exists( 'post', $this->post, Video_Details::NAME_KEY ) );
		$this->save_box( array() );
		$this->assertSame( "A rabbit wakes up.\nThen he stretches.", get_post_meta( $this->post, Video_Details::DESCRIPTION_KEY, true ) );
	}

	public function test_box_does_not_undo_a_value_set_elsewhere() {
		update_post_meta( $this->post, Video_Details::NAME_KEY, 'Set by an agent' );

		// The screen opened before the agent's change and the editor didn't touch the field.
		$this->save_box(
			array(
				'rsfv_loaded'           => array( 'name' => '' ),
				Video_Details::NAME_KEY => '',
			)
		);

		$this->assertSame( 'Set by an agent', get_post_meta( $this->post, Video_Details::NAME_KEY, true ) );
	}

	public function test_schema_uses_the_fields_and_falls_back_when_empty() {
		$before = Video_Schema::build( get_post( $this->post ) );
		$this->assertSame( 'Big Buck Bunny', $before['name'] );
		$this->assertSame( 'A short film.', $before['description'] );

		update_post_meta( $this->post, Video_Details::NAME_KEY, 'Bunny wakes up' );
		update_post_meta( $this->post, Video_Details::DESCRIPTION_KEY, 'A rabbit wakes up in the forest.' );
		$own = Video_Schema::build( get_post( $this->post ) );
		$this->assertSame( 'Bunny wakes up', $own['name'] );
		$this->assertSame( 'A rabbit wakes up in the forest.', $own['description'] );
		$this->assertSame( array_diff_key( $before, array_flip( array( 'name', 'description' ) ) ), array_diff_key( $own, array_flip( array( 'name', 'description' ) ) ) );

		// Only one filled: the other keeps its fallback.
		update_post_meta( $this->post, Video_Details::NAME_KEY, '   ' );
		$half = Video_Schema::build( get_post( $this->post ) );
		$this->assertSame( 'Big Buck Bunny', $half['name'] );
		$this->assertSame( 'A rabbit wakes up in the forest.', $half['description'] );

		// Both empty: identical to before.
		delete_post_meta( $this->post, Video_Details::NAME_KEY );
		update_post_meta( $this->post, Video_Details::DESCRIPTION_KEY, '' );
		$this->assertSame( $before, Video_Schema::build( get_post( $this->post ) ) );
	}

	public function test_section_shows_only_with_a_video_and_the_schema_on() {
		$html = $this->section();
		$this->assertStringContainsString( 'Video details for search', $html );
		$this->assertStringContainsString( 'own title and the excerpt.', $html );
		$this->assertStringContainsString( 'placeholder="Big Buck Bunny"', $html );

		Options::get_instance()->set( Video_Schema::OPTION, false );
		$this->assertSame( '', trim( $this->section() ) );
		Options::get_instance()->delete( Video_Schema::OPTION );

		delete_post_meta( $this->post, RSFV_EMBED_META_KEY );
		$this->assertSame( '', trim( $this->section() ) );
	}

	public function test_button_shows_only_when_ai_can_write() {
		// No provider in the test site: fields, no button, no script.
		$html = $this->section();
		$this->assertStringContainsString( 'rsfv-video-name', $html );
		$this->assertStringNotContainsString( 'Write video details', $html );
		$this->assertFalse( wp_script_is( Video_Details::HANDLE, 'enqueued' ) );

		add_filter( 'rsfv_write_video_details_available', '__return_true' );
		$html = $this->section();
		$this->assertStringContainsString( '>Write video details</button>', $html );
		$this->assertStringContainsString( 'from the title, excerpt and video title. Nothing changes until you click Keep.', $html );
		$this->assertTrue( wp_script_is( Video_Details::HANDLE, 'enqueued' ) );
		wp_dequeue_script( Video_Details::HANDLE );
		wp_deregister_script( Video_Details::HANDLE );

		// Block editor without AI: no button, but the script loads (canWrite is "": wp_localize_script casts scalars to strings) so typing marks the post changed.
		remove_all_filters( 'rsfv_write_video_details_available' );
		add_filter( 'rsfv_write_video_details_available', '__return_false' );
		set_current_screen( 'post' );
		get_current_screen()->is_block_editor( true );
		$html = $this->section();
		$this->assertStringNotContainsString( 'Write video details', $html );
		$this->assertTrue( wp_script_is( Video_Details::HANDLE, 'enqueued' ) );
		$this->assertStringContainsString( '"canWrite":""', (string) wp_scripts()->get_data( Video_Details::HANDLE, 'data' ) );
		$this->assertSame( array(), wp_scripts()->registered[ Video_Details::HANDLE ]->deps );
		wp_dequeue_script( Video_Details::HANDLE );
		wp_deregister_script( Video_Details::HANDLE );
		set_current_screen( 'front' );
		remove_all_filters( 'rsfv_write_video_details_available' );

		// Without edit rights there is no button even when a provider is there.
		$subscriber = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );
		$this->assertFalse( Video_Details::can_write( $this->post ) );

		if ( function_exists( 'wp_supports_ai' ) ) {
			remove_all_filters( 'rsfv_write_video_details_available' );
			add_filter( 'wp_supports_ai', '__return_false' );
			wp_set_current_user( $this->editor );
			$this->assertFalse( Video_Details::can_write( $this->post ) );
		}
	}

	public function test_products_say_short_description() {
		if ( ! post_type_exists( 'product' ) ) {
			$this->markTestSkipped( 'WooCommerce is not loaded.' );
		}
		Options::get_instance()->set( 'post_types', array( 'product' => true ) );
		set_post_type( $this->post, 'product' );
		add_filter( 'rsfv_write_video_details_available', '__return_true' );
		// WooCommerce's product caps aren't installed in the test site; give them to the editor here.
		$editor = get_user_by( 'id', $this->editor );
		foreach ( array( 'edit_products', 'edit_others_products', 'edit_published_products' ) as $cap ) {
			$editor->add_cap( $cap );
		}

		$html = $this->section();
		$this->assertStringContainsString( 'own title and the short description.', $html );
		$this->assertStringContainsString( 'from the title, short description and video title.', $html );
		wp_dequeue_script( Video_Details::HANDLE );
	}

	public function test_draft_route_permissions_and_nothing_is_written() {
		$subscriber = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$this->assertSame( 403, $this->draft( $subscriber )->get_status() );

		$sent = null;
		add_filter( 'rsfv_write_video_details_available', '__return_true' );
		add_filter(
			'rsfv_write_video_details_pre_draft',
			static function ( $answer, $inputs ) use ( &$sent ) {
				$sent = $inputs;
				return "```json\n{\"title\": \"Bunny wakes up\", \"description\": \"A rabbit wakes up in the forest.\"}\n```";
			},
			10,
			2
		);

		$response = $this->draft( $this->editor );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame(
			array(
				'title'       => 'Bunny wakes up',
				'description' => 'A rabbit wakes up in the forest.',
			),
			$response->get_data()
		);

		// Only the title, the excerpt and the video title are sent.
		$this->assertSame(
			array(
				'title'       => 'How it is made',
				'text'        => 'A short film.',
				'video_title' => 'Big Buck Bunny',
			),
			$sent
		);

		// Unsaved values on screen are used instead.
		$this->draft(
			$this->editor,
			array(
				'title'   => 'New <b>title</b>',
				'excerpt' => '<p>New excerpt</p>',
			)
		);
		$this->assertSame( 'New title', $sent['title'] );
		$this->assertSame( 'New excerpt', $sent['text'] );

		// The request writes nothing.
		$this->assertFalse( metadata_exists( 'post', $this->post, Video_Details::NAME_KEY ) );
		$this->assertFalse( metadata_exists( 'post', $this->post, Video_Details::DESCRIPTION_KEY ) );
	}

	public function test_draft_route_errors_carry_a_reason() {
		$reason = function ( $response ) {
			$data = $response->as_error()->get_error_data();
			return $data['reason'];
		};

		// No provider.
		$this->assertSame( 'no_provider', $reason( $this->draft( $this->editor ) ) );

		add_filter( 'rsfv_write_video_details_available', '__return_true' );

		$cases = array(
			array( new WP_Error( 'prompt_network_error', 'x', array( 'status' => 503 ) ), 'network' ),
			array( new WP_Error( 'prompt_client_error', 'x', array( 'status' => 401 ) ), 'denied' ),
			array( new WP_Error( 'prompt_client_error', 'x', array( 'status' => 429 ) ), 'limit' ),
			array( new WP_Error( 'prompt_token_limit_reached', 'x', array( 'status' => 400 ) ), 'limit' ),
			array( new WP_Error( 'prompt_upstream_server_error', 'x', array( 'status' => 500 ) ), 'upstream' ),
			array( new WP_Error( 'prompt_builder_error', 'x', array( 'status' => 500 ) ), 'other' ),
			array( 'Sorry, I can\'t help with that.', 'unusable' ),
			array( '{"title": "", "description": "x"}', 'unusable' ),
		);

		foreach ( $cases as list( $answer, $expected ) ) {
			$filter = static function () use ( $answer ) {
				return $answer;
			};
			add_filter( 'rsfv_write_video_details_pre_draft', $filter );
			$response = $this->draft( $this->editor );
			remove_filter( 'rsfv_write_video_details_pre_draft', $filter );
			$this->assertSame( $expected, $reason( $response ), is_string( $answer ) ? $answer : $answer->get_error_code() );
		}

		// Nothing to write from.
		wp_update_post(
			array(
				'ID'           => $this->post,
				'post_title'   => '',
				'post_excerpt' => '',
			)
		);
		delete_post_meta( $this->post, Meta_Cache::META );
		$this->assertSame( 'nothing', $reason( $this->draft( $this->editor ) ) );
	}

	public function test_instruction_names_only_post_or_product_and_the_locale() {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$sent = null;
		add_filter(
			'rsfv_write_video_details_pre_draft',
			static function ( $answer, $inputs, $instruction ) use ( &$sent ) {
				$sent = $instruction;
				return '{"title":"T","description":"D"}';
			},
			10,
			3
		);

		Video_Details::draft( get_post( $page ), Video_Details::inputs( get_post( $page ), 'A page', '' ) );

		$this->assertStringContainsString( "JSON with the post's title, its excerpt", $sent );
		$this->assertStringNotContainsString( 'page', $sent );
		$this->assertStringContainsString( 'locale ' . get_locale(), $sent );
	}

	public function test_answer_is_cleaned_and_cut_at_the_limits() {
		$long   = str_repeat( 'word ', 60 );
		$parsed = Video_Details::parse( '{"title": "<b>' . $long . '</b>", "description": "“' . $long . '”"}' );

		$this->assertLessThanOrEqual( Video_Details::TITLE_MAX, mb_strlen( $parsed['title'] ) );
		$this->assertLessThanOrEqual( Video_Details::DESCRIPTION_MAX, mb_strlen( $parsed['description'] ) );
		$this->assertStringEndsWith( 'word', $parsed['title'] );
		$this->assertStringStartsWith( 'word', $parsed['description'] );
		$this->assertStringNotContainsString( '<b>', $parsed['title'] );

		$this->assertSame( 'Quoted', Video_Details::parse( '{"title": "\"Quoted\"", "description": "Fine."}' )['title'] );
		$this->assertNull( Video_Details::parse( 'no json here' ) );
		$this->assertNull( Video_Details::parse( '{"title": 5, "description": "x"}' ) );
	}

	public function test_abilities_get_and_set_the_details() {
		if ( ! Abilities::is_supported() ) {
			$this->markTestSkipped( 'The Abilities API needs WordPress 6.9 or newer.' );
		}
		wp_set_current_user( $this->editor );

		$get = wp_get_ability( Abilities::GET_VIDEO )->execute( array( 'post_id' => $this->post ) );
		$this->assertSame( '', $get['video_name'] );
		$this->assertSame( '', $get['video_description'] );

		$set = wp_get_ability( Abilities::SET_VIDEO )->execute(
			array(
				'post_id'           => $this->post,
				'url'               => 'https://vimeo.com/76979871',
				'video_name'        => 'Bunny <i>wakes</i> up',
				'video_description' => "A rabbit.\nIn a forest.",
			)
		);
		$this->assertSame( 'Bunny wakes up', $set['video_name'] );
		$this->assertSame( "A rabbit.\nIn a forest.", $set['video_description'] );
		$this->assertSame( $set, wp_get_ability( Abilities::GET_VIDEO )->execute( array( 'post_id' => $this->post ) ) );

		// Left out: unchanged. Empty string: cleared.
		$keep = wp_get_ability( Abilities::SET_VIDEO )->execute(
			array(
				'post_id'    => $this->post,
				'url'        => 'https://vimeo.com/76979871',
				'video_name' => '',
			)
		);
		$this->assertSame( '', $keep['video_name'] );
		$this->assertSame( "A rabbit.\nIn a forest.", $keep['video_description'] );

		// The details alone, without a video, are refused.
		$alone = wp_get_ability( Abilities::SET_VIDEO )->execute(
			array(
				'post_id'    => $this->post,
				'video_name' => 'x',
			)
		);
		$this->assertWPError( $alone );
		$this->assertSame( 'ability_invalid_input', $alone->get_error_code() );
	}
}
