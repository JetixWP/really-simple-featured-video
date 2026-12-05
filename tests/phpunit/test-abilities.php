<?php
/**
 * Featured video abilities (Abilities API, WordPress 6.9+), 2.0.0.
 *
 * @package RSFV
 */

use RSFV\Abilities;
use RSFV\Options;

/**
 * Abilities tests: registration, schema, permissions, round trip, hosts, filter, REST.
 */
class Test_RSFV_Abilities extends RSFV_TestCase {

	/**
	 * Users by role.
	 *
	 * @var int[]
	 */
	private $users = array();

	/**
	 * Post owned by the author.
	 *
	 * @var int
	 */
	private $post;

	/**
	 * Post owned by someone else.
	 *
	 * @var int
	 */
	private $other_post;

	/**
	 * Set up.
	 */
	public function set_up() {
		parent::set_up();

		if ( ! Abilities::is_supported() ) {
			$this->markTestSkipped( 'The Abilities API needs WordPress 6.9 or newer.' );
		}

		foreach ( array( 'administrator', 'editor', 'author', 'subscriber' ) as $role ) {
			$this->users[ $role ] = self::factory()->user->create( array( 'role' => $role ) );
		}

		$this->post       = self::factory()->post->create( array( 'post_author' => $this->users['author'] ) );
		$this->other_post = self::factory()->post->create( array( 'post_author' => $this->users['editor'] ) );

		Options::get_instance()->set( 'post_types', array( 'post' => true ) );
	}

	/**
	 * Tear down.
	 */
	public function tear_down() {
		Options::get_instance()->delete( 'post_types' );
		Options::get_instance()->delete( 'blog_single_visibility' );
		parent::tear_down();
	}

	/**
	 * Run an ability as a user.
	 *
	 * @param string $name  Ability name.
	 * @param mixed  $input Input.
	 * @param string $role  Role key in $this->users.
	 * @return mixed
	 */
	private function call( $name, $input, $role = 'editor' ) {
		wp_set_current_user( $this->users[ $role ] );
		return wp_get_ability( $name )->execute( $input );
	}

	/**
	 * The three meta keys a post holds.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	private function stored( $post_id ) {
		return array(
			(string) get_post_meta( $post_id, RSFV_SOURCE_META_KEY, true ),
			(string) get_post_meta( $post_id, RSFV_META_KEY, true ),
			(string) get_post_meta( $post_id, RSFV_EMBED_META_KEY, true ),
		);
	}

	public function test_category_and_five_abilities_are_registered_and_public() {
		$this->assertTrue( Abilities::is_supported() );
		$this->assertNotNull( wp_get_ability_category( Abilities::CATEGORY ) );
		$this->assertCount( 5, Abilities::names() );

		$expected = array(
			Abilities::GET_VIDEO    => array( true, false, true ),
			Abilities::LIST_MISSING => array( true, false, true ),
			Abilities::SET_VIDEO    => array( false, false, true ),
			Abilities::REMOVE_VIDEO => array( false, true, true ),
			Abilities::DIAGNOSE     => array( true, false, true ),
		);

		foreach ( $expected as $name => list( $readonly, $destructive, $idempotent ) ) {
			$ability = wp_get_ability( $name );
			$this->assertInstanceOf( WP_Ability::class, $ability, $name );
			$this->assertSame( Abilities::CATEGORY, $ability->get_category(), $name );
			$this->assertTrue( $ability->get_meta_item( 'public' ), $name );
			$this->assertTrue( $ability->get_meta_item( 'show_in_rest' ), $name );
			$this->assertSame( array( 'public' => true ), $ability->get_meta_item( 'mcp' ), $name );
			$this->assertNotEmpty( $ability->get_input_schema(), $name );
			$this->assertNotEmpty( $ability->get_output_schema(), $name );

			$annotations = $ability->get_meta_item( 'annotations' );
			$this->assertSame( $readonly, $annotations['readonly'], $name );
			$this->assertSame( $destructive, $annotations['destructive'], $name );
			$this->assertSame( $idempotent, $annotations['idempotent'], $name );
		}
	}

	public function test_registration_is_guarded_and_hooked_on_the_abilities_api_actions() {
		// WordPress 6.9+ only: the constructor checks for the API before adding hooks.
		$source = (string) file_get_contents( RSFV_PLUGIN_DIR . 'includes/class-abilities.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$this->assertMatchesRegularExpression( '/function __construct\(\) \{\s*if \( ! self::is_supported\(\) \) \{\s*return;/', $source );
		$this->assertStringContainsString( "function_exists( 'wp_register_ability' )", $source );

		$this->assertNotFalse( has_action( 'wp_abilities_api_categories_init', array( Abilities::get_instance(), 'register_category' ) ) );
		$this->assertNotFalse( has_action( 'wp_abilities_api_init', array( Abilities::get_instance(), 'register_abilities' ) ) );
	}

	public function test_schema_rejects_bad_input() {
		$bad = array(
			array( Abilities::GET_VIDEO, null ),
			array( Abilities::GET_VIDEO, array() ),
			array( Abilities::GET_VIDEO, array( 'post_id' => 'abc' ) ),
			array( Abilities::GET_VIDEO, array( 'post_id' => 0 ) ),
			array(
				Abilities::GET_VIDEO,
				array(
					'post_id' => $this->post,
					'extra'   => 1,
				),
			),
			array( Abilities::SET_VIDEO, array( 'post_id' => $this->post ) ),
			array(
				Abilities::SET_VIDEO,
				array(
					'post_id'       => $this->post,
					'attachment_id' => 5,
					'url'           => 'https://youtu.be/aqz-KE-bpKQ',
				),
			),
			array(
				Abilities::SET_VIDEO,
				array(
					'post_id' => $this->post,
					'url'     => array( 'x' ),
				),
			),
			array(
				Abilities::SET_VIDEO,
				array(
					'post_id' => $this->post,
					'url'     => 'https://youtu.be/' . str_repeat( 'a', 2100 ),
				),
			),
			array( Abilities::LIST_MISSING, array( 'per_page' => 101 ) ),
			array( Abilities::LIST_MISSING, array( 'page' => 0 ) ),
			array( Abilities::LIST_MISSING, array( 'post_type' => 'Bad Type!' ) ),
			array( Abilities::REMOVE_VIDEO, array( 'post_id' => -3 ) ),
			array( Abilities::DIAGNOSE, 'post' ),
		);

		foreach ( $bad as $i => list( $name, $input ) ) {
			$result = $this->call( $name, $input );
			$this->assertWPError( $result, "case $i ($name)" );
			$this->assertSame( 'ability_invalid_input', $result->get_error_code(), "case $i ($name)" );
		}

		$this->assertSame( array( '', '', '' ), $this->stored( $this->post ) );
	}

	public function test_subscriber_is_denied_every_ability() {
		$this->set_embed_video( $this->post );

		foreach ( Abilities::names() as $name ) {
			$input  = Abilities::LIST_MISSING === $name ? array() : array( 'post_id' => $this->post );
			$input += Abilities::SET_VIDEO === $name ? array( 'url' => 'https://vimeo.com/76979871' ) : array();
			$result = $this->call( $name, $input, 'subscriber' );
			$this->assertWPError( $result, $name );
			$this->assertSame( 'ability_invalid_permissions', $result->get_error_code(), $name );
		}

		$this->assertSame( array( 'embed', '', 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' ), $this->stored( $this->post ) );
	}

	public function test_author_is_denied_another_authors_post_and_allowed_their_own() {
		$this->set_embed_video( $this->other_post );

		foreach ( array( Abilities::GET_VIDEO, Abilities::SET_VIDEO, Abilities::REMOVE_VIDEO, Abilities::DIAGNOSE ) as $name ) {
			$input = array( 'post_id' => $this->other_post );
			if ( Abilities::SET_VIDEO === $name ) {
				$input['url'] = 'https://vimeo.com/76979871';
			}
			$result = $this->call( $name, $input, 'author' );
			$this->assertWPError( $result, $name );
			$this->assertSame( 'ability_invalid_permissions', $result->get_error_code(), $name );
		}
		$this->assertSame( array( 'embed', '', 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' ), $this->stored( $this->other_post ) );

		$own = $this->call(
			Abilities::SET_VIDEO,
			array(
				'post_id' => $this->post,
				'url'     => 'https://vimeo.com/76979871',
			),
			'author'
		);
		$this->assertIsArray( $own );
		$this->assertSame( 'embed', $own['source'] );
	}

	public function test_media_menus_and_missing_posts_are_not_targets() {
		$attachment = $this->create_video_attachment( $this->users['editor'] );

		foreach ( array( $attachment, 999999 ) as $post_id ) {
			$result = $this->call( Abilities::GET_VIDEO, array( 'post_id' => $post_id ), 'administrator' );
			$this->assertWPError( $result );
			$this->assertSame( 'ability_invalid_permissions', $result->get_error_code() );
		}
	}

	public function test_set_get_remove_round_trip_with_an_embed() {
		$set = $this->call(
			Abilities::SET_VIDEO,
			array(
				'post_id' => $this->post,
				'url'     => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
			)
		);
		$this->assertIsArray( $set );
		$this->assertTrue( $set['has_video'] );
		$this->assertSame( 'embed', $set['source'] );
		$this->assertSame( 'youtube', $set['embed_host'] );
		$this->assertSame( array( 'embed', '', 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' ), $this->stored( $this->post ) );

		// Idempotent: the same call again changes nothing.
		$again = $this->call(
			Abilities::SET_VIDEO,
			array(
				'post_id' => $this->post,
				'url'     => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
			)
		);
		$this->assertSame( $set, $again );

		$get = $this->call( Abilities::GET_VIDEO, array( 'post_id' => $this->post ) );
		$this->assertSame( $set, $get );
		$this->assertSame( '16:9', $get['aspect'] );
		$this->assertTrue( $get['post_type_enabled'] );

		$removed = $this->call( Abilities::REMOVE_VIDEO, array( 'post_id' => $this->post ) );
		$this->assertSame(
			array(
				'post_id'   => $this->post,
				'removed'   => true,
				'has_video' => false,
			),
			$removed
		);
		$this->assertSame( array( '', '', '' ), $this->stored( $this->post ) );

		$again = $this->call( Abilities::REMOVE_VIDEO, array( 'post_id' => $this->post ) );
		$this->assertFalse( $again['removed'] );

		$get = $this->call( Abilities::GET_VIDEO, array( 'post_id' => $this->post ) );
		$this->assertFalse( $get['has_video'] );
		$this->assertSame( 'none', $get['source'] );
	}

	public function test_set_get_round_trip_with_a_media_library_video() {
		$video  = $this->create_video_attachment( $this->users['editor'] );
		$poster = self::factory()->attachment->create( array( 'post_mime_type' => 'image/jpeg' ) );
		update_post_meta( $this->post, RSFV_POSTER_META_KEY, $poster );
		$this->set_embed_video( $this->post );

		$set = $this->call(
			Abilities::SET_VIDEO,
			array(
				'post_id'       => $this->post,
				'attachment_id' => $video,
			)
		);
		$this->assertSame( 'self', $set['source'] );
		$this->assertSame( $video, $set['attachment_id'] );
		$this->assertStringContainsString( 'rsfv-test.mp4', $set['video_url'] );
		$this->assertSame( '', $set['embed_url'] );
		$this->assertSame( $poster, $set['poster_id'] );
		// Switching to the file clears the embed link, as the Featured Video box and Video Tools do.
		$this->assertSame( array( 'self', (string) $video, '' ), $this->stored( $this->post ) );
		// The poster key is never written.
		$this->assertSame( (string) $poster, (string) get_post_meta( $this->post, RSFV_POSTER_META_KEY, true ) );

		$this->assertSame( $set, $this->call( Abilities::GET_VIDEO, array( 'post_id' => $this->post ) ) );
	}

	public function test_attachment_must_be_a_video() {
		$image = self::factory()->attachment->create( array( 'post_mime_type' => 'image/jpeg' ) );

		foreach ( array( $image, $this->other_post, 987654 ) as $id ) {
			$result = $this->call(
				Abilities::SET_VIDEO,
				array(
					'post_id'       => $this->post,
					'attachment_id' => $id,
				)
			);
			$this->assertWPError( $result );
			$this->assertSame( 'rsfv_not_a_video', $result->get_error_code() );
		}
		$this->assertSame( array( '', '', '' ), $this->stored( $this->post ) );
	}

	public function test_private_video_of_another_user_cannot_be_used() {
		$video = $this->create_video_attachment( $this->users['editor'] );
		wp_update_post(
			array(
				'ID'          => $video,
				'post_status' => 'private',
			)
		);

		$result = $this->call(
			Abilities::SET_VIDEO,
			array(
				'post_id'       => $this->post,
				'attachment_id' => $video,
			),
			'author'
		);
		$this->assertWPError( $result );
		$this->assertSame( 'rsfv_attachment_forbidden', $result->get_error_code() );
	}

	public function test_only_https_links_on_supported_hosts_are_accepted() {
		$rejected = array(
			'http://www.youtube.com/watch?v=aqz-KE-bpKQ',
			'https://evil.example.com/watch?v=aqz-KE-bpKQ',
			'https://www.youtube.com.evil.example/watch?v=aqz-KE-bpKQ',
			'https://user:pass@www.youtube.com/watch?v=aqz-KE-bpKQ',
			'javascript:alert(1)//https://youtu.be/aqz-KE-bpKQ',
			'https://www.youtube.com/watch?v=short',
			'https://example.com/video.mp4',
			'https://127.0.0.1/w/9c9de5e8-0a1e-484a-b099-e80766180a6d-x',
			'//www.youtube.com/watch?v=aqz-KE-bpKQ',
			"https://www.youtube.com/watch?v=aqz-KE-bpKQ\r\nX-Injected: 1",
		);

		foreach ( $rejected as $url ) {
			$result = $this->call(
				Abilities::SET_VIDEO,
				array(
					'post_id' => $this->post,
					'url'     => $url,
				)
			);
			$this->assertWPError( $result, $url );
			$this->assertSame( 'rsfv_unsupported_url', $result->get_error_code(), $url );
		}
		$this->assertSame( array( '', '', '' ), $this->stored( $this->post ) );

		$accepted = array(
			'https://youtu.be/aqz-KE-bpKQ'              => 'youtube',
			'https://vimeo.com/76979871'                => 'vimeo',
			'https://www.dailymotion.com/video/x8abcd1' => 'dailymotion',
			'https://iframe.mediadelivery.net/embed/12345/0b6f1c9e-1c5b-4b53-9f8e-2f2d6c0f7a10' => 'bunny',
			'https://framatube.org/w/9c9de5e8-0a1e-484a-b099-e80766180a6d' => 'peertube',
			'https://www.loom.com/share/0123456789abcdef0123456789abcdef' => 'loom',
			'https://fast.wistia.com/medias/abcde12345' => 'wistia',
		);

		foreach ( $accepted as $url => $host ) {
			$result = $this->call(
				Abilities::SET_VIDEO,
				array(
					'post_id' => $this->post,
					'url'     => $url,
				)
			);
			$this->assertIsArray( $result, $url );
			$this->assertSame( $host, $result['embed_host'], $url );
			$this->assertSame( $url, get_post_meta( $this->post, RSFV_EMBED_META_KEY, true ) );
		}
	}

	public function test_set_makes_no_http_request() {
		$requests = 0;
		$count    = static function ( $pre ) use ( &$requests ) {
			++$requests;
			return $pre;
		};
		add_filter( 'pre_http_request', $count );

		$this->call(
			Abilities::SET_VIDEO,
			array(
				'post_id' => $this->post,
				'url'     => 'https://vimeo.com/76979871',
			)
		);
		remove_filter( 'pre_http_request', $count );

		$this->assertSame( 0, $requests );
	}

	public function test_list_posts_without_video() {
		$this->set_embed_video( $this->other_post );
		$empty_embed = self::factory()->post->create( array( 'post_author' => $this->users['editor'] ) );
		update_post_meta( $empty_embed, RSFV_SOURCE_META_KEY, 'embed' );
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );

		$result = $this->call( Abilities::LIST_MISSING, null );
		$ids    = wp_list_pluck( $result['posts'], 'post_id' );
		$this->assertContains( $this->post, $ids );
		$this->assertContains( $empty_embed, $ids );
		$this->assertNotContains( $this->other_post, $ids );
		$this->assertNotContains( $page, $ids, 'Pages are not an enabled post type here.' );
		$this->assertSame( array( 'post' ), $result['post_types'] );
		$this->assertSame( 20, $result['per_page'] );

		// Paged.
		$paged = $this->call(
			Abilities::LIST_MISSING,
			array(
				'per_page' => 1,
				'page'     => 2,
			)
		);
		$this->assertCount( 1, $paged['posts'] );
		$this->assertSame( $result['total'], $paged['total'] );
		$this->assertSame( $result['total'], $paged['total_pages'] );

		// An author sees only their own posts.
		$author = $this->call( Abilities::LIST_MISSING, array(), 'author' );
		$this->assertSame( array( $this->post ), wp_list_pluck( $author['posts'], 'post_id' ) );

		// A post type that is off is refused.
		$off = $this->call( Abilities::LIST_MISSING, array( 'post_type' => 'page' ) );
		$this->assertWPError( $off );
		$this->assertSame( 'rsfv_post_type_not_enabled', $off->get_error_code() );
	}

	public function test_diagnose_cases() {
		$no_video = $this->call( Abilities::DIAGNOSE, array( 'post_id' => $this->post ) );
		$this->assertSame( 'no_video', $no_video['status'] );
		$this->assertFalse( $no_video['has_video'] );

		$this->set_embed_video( $this->post );
		$this->assertSame( 'check_page', $this->call( Abilities::DIAGNOSE, array( 'post_id' => $this->post ) )['status'] );

		Options::get_instance()->set( 'blog_single_visibility', false );
		$this->assertSame( 'hidden_on_single_posts', $this->call( Abilities::DIAGNOSE, array( 'post_id' => $this->post ) )['status'] );
		Options::get_instance()->delete( 'blog_single_visibility' );

		Options::get_instance()->set( 'post_types', array( 'page' => true ) );
		$off = $this->call( Abilities::DIAGNOSE, array( 'post_id' => $this->post ) );
		$this->assertSame( 'post_type_off', $off['status'] );
		$this->assertStringContainsString( 'rsfv-settings', $off['fix_url'] );
	}

	public function test_public_filter_turns_exposure_off() {
		$off = static function () {
			return false;
		};
		$this->reregister_with( $off );

		foreach ( Abilities::names() as $name ) {
			$ability = wp_get_ability( $name );
			$this->assertInstanceOf( WP_Ability::class, $ability, $name );
			$this->assertFalse( $ability->get_meta_item( 'public' ), $name );
			$this->assertFalse( $ability->get_meta_item( 'show_in_rest' ), $name );
			$this->assertSame( array( 'public' => false ), $ability->get_meta_item( 'mcp' ), $name );
		}

		// Not reachable over REST any more.
		wp_set_current_user( $this->users['editor'] );
		$request = new WP_REST_Request( 'GET', '/wp-abilities/v1/abilities/' . Abilities::GET_VIDEO . '/run' );
		$request->set_query_params( array( 'input' => array( 'post_id' => $this->post ) ) );
		$this->assertSame( 404, rest_get_server()->dispatch( $request )->get_status() );

		$this->reregister_with( null );
		$this->assertTrue( wp_get_ability( Abilities::GET_VIDEO )->get_meta_item( 'show_in_rest' ) );
	}

	/**
	 * Re-register RSFV's abilities with a rsfv_abilities_public callback.
	 *
	 * @param callable|null $filter Filter, or null for none.
	 */
	private function reregister_with( $filter ) {
		global $wp_filter;

		foreach ( Abilities::names() as $name ) {
			wp_unregister_ability( $name );
		}

		if ( $filter ) {
			add_filter( 'rsfv_abilities_public', $filter );
		}

		// Run only RSFV's callback on the registration action.
		$saved = isset( $wp_filter['wp_abilities_api_init'] ) ? $wp_filter['wp_abilities_api_init'] : null;
		unset( $wp_filter['wp_abilities_api_init'] );
		add_action( 'wp_abilities_api_init', array( Abilities::get_instance(), 'register_abilities' ) );
		do_action( 'wp_abilities_api_init', WP_Abilities_Registry::get_instance() );
		$wp_filter['wp_abilities_api_init'] = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		if ( $filter ) {
			remove_filter( 'rsfv_abilities_public', $filter );
		}
	}

	/**
	 * Run an ability over REST.
	 *
	 * @param string $method HTTP method.
	 * @param string $name   Ability name.
	 * @param array  $input  Input.
	 * @param string $role   Role key.
	 * @return WP_REST_Response
	 */
	private function rest( $method, $name, $input, $role ) {
		wp_set_current_user( $this->users[ $role ] );
		$request = new WP_REST_Request( $method, '/wp-abilities/v1/abilities/' . $name . '/run' );

		if ( 'POST' === $method ) {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( wp_json_encode( array( 'input' => $input ) ) );
		} else {
			// GET and DELETE send the input as a query string, so numbers arrive as strings.
			$request->set_query_params( array( 'input' => array_map( 'strval', $input ) ) );
		}

		return rest_get_server()->dispatch( $request );
	}

	public function test_rest_run_endpoint_as_editor_and_subscriber() {
		$calls = array(
			array( 'GET', Abilities::LIST_MISSING, array( 'per_page' => 5 ) ),
			array(
				'POST',
				Abilities::SET_VIDEO,
				array(
					'post_id' => $this->post,
					'url'     => 'https://vimeo.com/76979871',
				),
			),
			array( 'GET', Abilities::GET_VIDEO, array( 'post_id' => $this->post ) ),
			array( 'GET', Abilities::DIAGNOSE, array( 'post_id' => $this->post ) ),
			array( 'DELETE', Abilities::REMOVE_VIDEO, array( 'post_id' => $this->post ) ),
		);

		// Subscriber first: every call refused, nothing written.
		foreach ( $calls as list( $method, $name, $input ) ) {
			$response = $this->rest( $method, $name, $input, 'subscriber' );
			$this->assertSame( 403, $response->get_status(), "subscriber $name" );
		}
		$this->assertSame( array( '', '', '' ), $this->stored( $this->post ) );

		// Signed out: 401.
		wp_set_current_user( 0 );
		$request = new WP_REST_Request( 'GET', '/wp-abilities/v1/abilities/' . Abilities::GET_VIDEO . '/run' );
		$request->set_query_params( array( 'input' => array( 'post_id' => (string) $this->post ) ) );
		$this->assertSame( 401, rest_get_server()->dispatch( $request )->get_status() );

		// Editor: every call works.
		$data = array();
		foreach ( $calls as list( $method, $name, $input ) ) {
			$response = $this->rest( $method, $name, $input, 'editor' );
			$this->assertSame( 200, $response->get_status(), "editor $name: " . wp_json_encode( $response->get_data() ) );
			$data[ $name ] = $response->get_data();
		}

		$this->assertContains( $this->post, wp_list_pluck( $data[ Abilities::LIST_MISSING ]['posts'], 'post_id' ) );
		$this->assertSame( 'vimeo', $data[ Abilities::SET_VIDEO ]['embed_host'] );
		$this->assertSame( 'https://vimeo.com/76979871', $data[ Abilities::GET_VIDEO ]['embed_url'] );
		$this->assertSame( 'check_page', $data[ Abilities::DIAGNOSE ]['status'] );
		$this->assertTrue( $data[ Abilities::REMOVE_VIDEO ]['removed'] );
		$this->assertSame( array( '', '', '' ), $this->stored( $this->post ) );

		// The method follows the annotations: a read-only ability refuses POST, set refuses GET.
		$this->assertSame( 405, $this->rest( 'POST', Abilities::GET_VIDEO, array( 'post_id' => $this->post ), 'editor' )->get_status() );
		$this->assertSame( 405, $this->rest( 'GET', Abilities::SET_VIDEO, array( 'post_id' => $this->post ), 'editor' )->get_status() );

		// Bad input and a disallowed host come back as 400.
		$this->assertSame( 400, $this->rest( 'GET', Abilities::GET_VIDEO, array( 'post_id' => 'abc' ), 'editor' )->get_status() );
		$bad_host = $this->rest(
			'POST',
			Abilities::SET_VIDEO,
			array(
				'post_id' => $this->post,
				'url'     => 'https://evil.example.com/v/1',
			),
			'editor'
		);
		$this->assertSame( 400, $bad_host->get_status() );
		$this->assertSame( 'rsfv_unsupported_url', $bad_host->as_error()->get_error_code() );
	}

	public function test_abilities_are_listed_over_rest_for_editors() {
		wp_set_current_user( $this->users['editor'] );
		$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wp-abilities/v1/abilities' ) );
		$this->assertSame( 200, $response->get_status() );
		$names = wp_list_pluck( $response->get_data(), 'name' );
		foreach ( Abilities::names() as $name ) {
			$this->assertContains( $name, $names );
		}
	}
}
