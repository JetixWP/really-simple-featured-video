<?php
/**
 * Capability checks on every RSFV REST route and the settings AJAX call.
 *
 * @package RSFV
 */

/**
 * Capability tests.
 */
class Test_RSFV_Capabilities extends RSFV_TestCase {

	/**
	 * Routes anyone may call. The analytics collector counts anonymous views.
	 *
	 * @var string[]
	 */
	const PUBLIC_ROUTES = array( '/rsfv/v1/analytics/collect' );

	/**
	 * All rsfv/v1 route handlers.
	 *
	 * @return array[] [ route, methods, handler ]
	 */
	private function get_handlers() {
		do_action( 'rest_api_init', rest_get_server() );

		$found = array();

		foreach ( rest_get_server()->get_routes( 'rsfv/v1' ) as $route => $handlers ) {
			if ( '/rsfv/v1' === $route ) {
				continue;
			}

			foreach ( $handlers as $handler ) {
				$found[] = array( $route, implode( ',', array_keys( $handler['methods'] ) ), $handler );
			}
		}

		return $found;
	}

	/**
	 * Build a request whose ID parameters point at a post.
	 *
	 * @param string $route   Route regex.
	 * @param string $methods Methods.
	 * @param int    $post_id Post ID.
	 *
	 * @return WP_REST_Request
	 */
	private function request_for( $route, $methods, $post_id ) {
		$method  = explode( ',', $methods )[0];
		$path    = preg_replace( '/\(\?P<[a-z_]+>[^)]+\)/', (string) $post_id, $route );
		$request = new WP_REST_Request( $method, $path );

		foreach ( array( 'id', 'post_id', 'postId' ) as $key ) {
			$request->set_param( $key, $post_id );
		}

		return $request;
	}

	/**
	 * Whether a permission callback allowed the request.
	 *
	 * @param mixed $result Callback result.
	 *
	 * @return bool
	 */
	private function allowed( $result ) {
		return true === $result;
	}

	public function test_routes_are_registered() {
		$this->assertNotEmpty( $this->get_handlers() );
	}

	public function test_every_route_has_a_permission_callback() {
		foreach ( $this->get_handlers() as list( $route, $methods, $handler ) ) {
			$this->assertNotEmpty( $handler['permission_callback'], "$methods $route has no permission_callback" );
			$this->assertNotSame( '__return_true', $handler['permission_callback'], "$methods $route is open to everyone" );
		}
	}

	public function test_visitors_and_subscribers_are_refused() {
		$admin   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$post_id = self::factory()->post->create( array( 'post_author' => $admin ) );

		foreach ( array( 0, self::factory()->user->create( array( 'role' => 'subscriber' ) ) ) as $user ) {
			wp_set_current_user( $user );

			foreach ( $this->get_handlers() as list( $route, $methods, $handler ) ) {
				if ( in_array( $route, self::PUBLIC_ROUTES, true ) ) {
					continue;
				}

				$result = call_user_func( $handler['permission_callback'], $this->request_for( $route, $methods, $post_id ) );

				$this->assertFalse( $this->allowed( $result ), "$methods $route allowed user $user" );
			}
		}
	}

	public function test_author_cannot_change_another_authors_post() {
		$admin   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$post_id = self::factory()->post->create( array( 'post_author' => $admin ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );

		foreach ( $this->get_handlers() as list( $route, $methods, $handler ) ) {
			// Only routes that act on one post.
			if ( false === strpos( $route, '/posts/update-' ) && false === strpos( $route, '/studio/' ) ) {
				continue;
			}

			if ( '/rsfv/v1/studio/upload' === $route ) {
				continue;
			}

			$result = call_user_func( $handler['permission_callback'], $this->request_for( $route, $methods, $post_id ) );

			$this->assertFalse( $this->allowed( $result ), "$methods $route let an author edit someone else's post" );
		}
	}

	public function test_admin_is_allowed() {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		$post_id = self::factory()->post->create( array( 'post_author' => $admin ) );

		foreach ( $this->get_handlers() as list( $route, $methods, $handler ) ) {
			$result = call_user_func( $handler['permission_callback'], $this->request_for( $route, $methods, $post_id ) );

			$this->assertTrue( $this->allowed( $result ), "$methods $route refused an administrator" );
		}
	}

	public function test_theme_engine_ajax_needs_manage_options() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertFalse( current_user_can( 'manage_options' ) );

		// The settings tabs register this handler when the admin loads them.
		if ( ! has_action( 'wp_ajax_rsfv_current_theme_compat' ) ) {
			if ( ! class_exists( '\RSFV\Settings\Admin_Settings', false ) ) {
				require_once RSFV_PLUGIN_DIR . 'includes/Settings/class-admin-settings.php';
			}
			\RSFV\Settings\Admin_Settings::get_settings_pages();
		}
		$this->assertNotFalse( has_action( 'wp_ajax_rsfv_current_theme_compat' ) );

		$_POST['_wpnonce']    = wp_create_nonce( 'rsfv_admin_nonce' );
		$_REQUEST['_wpnonce'] = $_POST['_wpnonce']; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		add_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ) );
		add_filter( 'wp_doing_ajax', '__return_true' );

		ob_start();
		try {
			do_action( 'wp_ajax_rsfv_current_theme_compat' );
		} catch ( RSFV_Test_Die $e ) {
			unset( $e );
		}
		$output = ob_get_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ) );
		remove_filter( 'wp_doing_ajax', '__return_true' );

		$response = json_decode( $output, true );

		$this->assertFalse( is_array( $response ) && ! empty( $response['success'] ), 'An editor got the theme engine status.' );
	}

	/**
	 * Die handler for AJAX tests.
	 *
	 * @return callable
	 */
	public function get_die_handler() {
		return static function () {
			throw new RSFV_Test_Die();
		};
	}
}

/**
 * Thrown instead of dying.
 */
class RSFV_Test_Die extends Exception {}
