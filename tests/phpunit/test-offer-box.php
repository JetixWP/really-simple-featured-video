<?php
/**
 * The Limited Time Offer in the places 1.5.0 showed its promo, until its end date (2.1.0, brief decisions 23, 26 to 28).
 *
 * @package RSFV
 */

use RSFV\Upgrade_Card;

/**
 * Offer box tests.
 */
class Test_RSFV_Offer_Box extends RSFV_TestCase {

	/**
	 * Render the Settings sidebar template to a string.
	 *
	 * @param string $current_tab Settings tab, as html-admin-settings.php sets it.
	 *
	 * @return string
	 */
	private function render( $current_tab = 'general' ) {
		ob_start();
		require RSFV_PLUGIN_DIR . 'includes/Settings/Views/html-admin-sidebar-promo.php';
		return (string) ob_get_clean();
	}

	/**
	 * Skip tests that need the offer on: with PRO, or after the offer's real end date.
	 */
	private function require_offer_period() {
		if ( Upgrade_Card::has_pro() ) {
			$this->markTestSkipped( 'PRO is active.' );
		}
		if ( wp_date( 'Y-m-d' ) > Upgrade_Card::OFFER_END_DATE ) {
			$this->markTestSkipped( 'The offer ended on ' . Upgrade_Card::OFFER_END_DATE . '.' );
		}
	}

	/**
	 * Tear down.
	 */
	public function tear_down() {
		remove_all_filters( 'rsfv_show_offer_box' );
		remove_all_filters( 'rsfv_offer_end_date' );
		unset( $GLOBALS['_updated_user_settings'] );
		parent::tear_down();
	}

	public function test_admin_without_pro_sees_the_offer() {
		$this->require_offer_period();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$html = $this->render();
		$this->assertStringContainsString( 'upgrade-box rsfv-bf', $html );
		$this->assertStringContainsString( '>Limited Time Offer<', $html );
		$this->assertStringContainsString( 'Up to 50% off', $html );
		$this->assertStringContainsString( 'RSFV PRO for life, from $59', $html );
		$this->assertSame( 2, substr_count( $html, '>Offer price<' ) );
		$this->assertStringContainsString( 'video position in the gallery, custom aspect ratio, gallery thumbnail', $html );
		$this->assertStringContainsString( 'Compare free vs PRO', $html );
		$this->assertStringContainsString( 'rsfv-upgrade-founder', $html );
		$this->assertStringContainsString( '<p class="rsfv-bf__ends"><span class="dashicons dashicons-clock" aria-hidden="true"></span>Ends January 31</p>', $html );

		foreach ( array( 'Black Friday', 'Ends December', 'gallery order, thumbnails, aspect ratios', 'rsfv-upgrade-card__dismiss' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $html, $gone );
		}
	}

	public function test_every_checkout_link_carries_the_coupon_and_prices_are_unchanged() {
		$this->require_offer_period();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$html = $this->render();
		preg_match_all( '#href="(https://checkout\.freemius\.com/[^"]+)"#', $html, $links );
		$this->assertCount( 3, $links[1] );
		foreach ( $links[1] as $link ) {
			$link = html_entity_decode( $link );
			$this->assertStringStartsWith( 'https://checkout.freemius.com/plugin/8537/plan/37071/licenses/', $link );
			$this->assertStringContainsString( 'billing_cycle=lifetime&coupon=BLACKFRIDAY26&hide_coupon=true', $link );
		}
		$this->assertStringContainsString( '/licenses/1/', html_entity_decode( implode( ' ', $links[1] ) ) );
		$this->assertStringContainsString( '/licenses/unlimited/', html_entity_decode( implode( ' ', $links[1] ) ) );

		foreach ( array( '$199</s>', '$99</strong>', '$89</s>', '$59</strong>', 'Best value · save 50%', 'Save 34%', 'Claim 50% off' ) as $kept ) {
			$this->assertStringContainsString( $kept, $html, $kept );
		}
	}

	public function test_not_dismissible_the_card_dismissal_does_not_hide_it() {
		$this->require_offer_period();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$GLOBALS['_updated_user_settings'] = array( Upgrade_Card::SETTING => Upgrade_Card::HIDDEN ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$this->assertFalse( Upgrade_Card::is_visible() );
		$this->assertTrue( Upgrade_Card::offer_is_visible() );
		$this->assertStringContainsString( 'rsfv-bf', $this->render() );
	}

	public function test_non_admins_never_see_it() {
		foreach ( array( 'editor', 'author', 'subscriber' ) as $role ) {
			wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
			$this->assertFalse( Upgrade_Card::offer_is_visible(), $role );
			$this->assertSame( '', trim( $this->render() ), $role );
		}
	}

	public function test_hidden_when_pro_is_active() {
		// PRO can't be loaded here (it never goes in this repo's tests); its presence is what has_pro() reports.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter( 'rsfv_offer_end_date', static fn() => '2999-12-31' );
		$this->assertSame( ! Upgrade_Card::has_pro(), Upgrade_Card::offer_is_visible() );

		$source = (string) file_get_contents( RSFV_PLUGIN_DIR . 'includes/class-upgrade-card.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$this->assertMatchesRegularExpression( '/function offer_is_visible\(\) \{\s*\$visible = ! self::has_pro\(\)\s*&& current_user_can\( \'manage_options\' \)\s*&& wp_date\( \'Y-m-d\' \) <= self::offer_end_date\(\);/', $source );

		add_filter( 'rsfv_show_offer_box', '__return_false' );
		$this->assertSame( '', trim( $this->render() ) );
	}

	public function test_rendering_raises_no_php_notices() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$errors = array();
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
		set_error_handler(
			static function ( $errno, $errstr ) use ( &$errors ) {
				$errors[] = $errstr;
				return true;
			}
		);
		$this->render();
		restore_error_handler();
		$this->assertSame( array(), $errors );
	}

	public function test_shows_on_every_settings_tab_including_upgrade() {
		$this->require_offer_period();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		foreach ( array( 'general', 'woocommerce', 'help', 'upgrade' ) as $tab ) {
			$html = $this->render( $tab );
			$this->assertStringContainsString( 'rsfv-bf', $html, $tab );
			$this->assertStringContainsString( 'utm_campaign=settings-sidebar', $html, $tab );
		}
	}

	/**
	 * Render a template or callback to a string.
	 *
	 * @param callable $callback Prints the markup.
	 *
	 * @return string
	 */
	private function capture( $callback ) {
		ob_start();
		$callback();
		return (string) ob_get_clean();
	}

	/**
	 * Video Studio page markup.
	 *
	 * @return string
	 */
	private function render_studio_page() {
		if ( ! class_exists( '\RSFV\Studio\Admin_Page' ) ) {
			require_once RSFV_PLUGIN_DIR . 'includes/Studio/class-admin-page.php';
		}
		$page = ( new ReflectionClass( '\RSFV\Studio\Admin_Page' ) )->newInstanceWithoutConstructor();
		return $this->capture( array( $page, 'render' ) );
	}

	/**
	 * Upgrade tab markup.
	 *
	 * @return string
	 */
	private function render_upgrade_tab() {
		return $this->capture(
			static function () {
				require RSFV_PLUGIN_DIR . 'includes/Settings/Views/html-admin-settings-upgrade.php';
			}
		);
	}

	public function test_video_studio_sidebar_has_the_box_with_its_campaign() {
		$this->require_offer_period();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$html = $this->render_studio_page();
		$this->assertStringContainsString( '<div class="sidebar rsfv-studio-sidebar">', $html );
		$this->assertSame( 1, substr_count( $html, 'upgrade-box rsfv-bf' ) );
		$this->assertStringContainsString( 'utm_campaign=studio-sidebar', $html );
		$this->assertStringNotContainsString( 'utm_campaign=settings-sidebar', $html );
		$this->assertSame( 3, substr_count( $html, 'coupon=BLACKFRIDAY26&#038;hide_coupon=true' ) );
		$this->assertStringNotContainsString( 'rsfv-upgrade-card', $html );

		add_filter( 'rsfv_show_offer_box', '__return_false' );
		$html = $this->render_studio_page();
		$this->assertStringNotContainsString( 'rsfv-studio-sidebar', $html, 'No empty sidebar column without the box.' );
		$this->assertStringContainsString( 'id="rsfv-studio-page"', $html );
	}

	public function test_upgrade_tab_hero_eyebrow() {
		$this->require_offer_period();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$html = $this->render_upgrade_tab();
		$this->assertStringContainsString( '<p class="rsfv-pro-eyebrow"><span class="dashicons dashicons-tag rsfv-promo-icon" aria-hidden="true"></span>Limited time offer · up to 50% off · ends January 31</p>', $html );
		$this->assertStringNotContainsString( 'Black Friday', $html );
		$this->assertStringContainsString( '>Get PRO from $59</a>', $html );
		$this->assertStringNotContainsString( 'See PRO plans', $html );

		add_filter( 'rsfv_show_offer_box', '__return_false' );
		$html = $this->render_upgrade_tab();
		$this->assertStringNotContainsString( 'rsfv-pro-eyebrow', $html );
		$this->assertStringContainsString( '>See PRO plans</a>', $html );
		$this->assertStringNotContainsString( '$59', $html );
	}

	public function test_studio_data_turns_the_template_card_offer_on_for_admins_only() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		add_filter( 'rsfv_offer_end_date', static fn() => '2999-12-31' );

		wp_set_current_user( $admin );
		$this->assertSame( ! Upgrade_Card::has_pro(), \RSFV\Studio\Studio::get_base_data()['showOffer'] );
		$this->assertSame( 'December 31', \RSFV\Studio\Studio::get_base_data()['offerEnds'] );

		wp_set_current_user( $editor );
		$this->assertFalse( \RSFV\Studio\Studio::get_base_data()['showOffer'] );

		wp_set_current_user( $admin );
		add_filter( 'rsfv_show_offer_box', '__return_false' );
		$this->assertFalse( \RSFV\Studio\Studio::get_base_data()['showOffer'] );
	}

	public function test_studio_build_has_the_offer_line() {
		$js = (string) file_get_contents( RSFV_PLUGIN_DIR . 'assets/js/studio/studio.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$this->assertStringContainsString( 'Limited time offer: up to 50%% off, ends %s', $js );
		$this->assertStringContainsString( 'offerEnds', $js );
		$this->assertStringContainsString( 'Get the PRO deal', $js );
		$this->assertStringContainsString( 'showOffer', $js );
		$this->assertStringNotContainsString( 'Black Friday', $js );
		$this->assertStringNotContainsString( 'ends December', $js );
	}

	public function test_end_date_is_january_31_2027_in_one_filterable_place() {
		$this->assertSame( '2027-01-31', Upgrade_Card::OFFER_END_DATE );
		$this->assertSame( '2027-01-31', Upgrade_Card::offer_end_date() );
		$this->assertSame( 'January 31', Upgrade_Card::offer_end_label() );

		add_filter( 'rsfv_offer_end_date', static fn() => '2027-03-15' );
		$this->assertSame( '2027-03-15', Upgrade_Card::offer_end_date() );
		$this->assertSame( 'March 15', Upgrade_Card::offer_end_label() );

		remove_all_filters( 'rsfv_offer_end_date' );
		add_filter( 'rsfv_offer_end_date', static fn() => 'soon' );
		$this->assertSame( '2027-01-31', Upgrade_Card::offer_end_date(), 'A bad value falls back to the constant.' );
	}

	public function test_shows_through_its_last_day_in_the_site_time_zone() {
		if ( Upgrade_Card::has_pro() ) {
			$this->markTestSkipped( 'PRO is active.' );
		}
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$today = wp_date( 'Y-m-d' );
		add_filter( 'rsfv_offer_end_date', static fn() => $today );
		$this->assertTrue( Upgrade_Card::offer_is_visible(), 'The last day still shows the offer.' );
		$this->assertStringContainsString( 'Ends ' . wp_date( 'F j' ), $this->render() );
	}

	public function test_the_day_after_it_is_gone_everywhere() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$yesterday = wp_date( 'Y-m-d', time() - DAY_IN_SECONDS );
		add_filter( 'rsfv_offer_end_date', static fn() => $yesterday );

		$errors = array();
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
		set_error_handler(
			static function ( $errno, $errstr ) use ( &$errors ) {
				$errors[] = $errstr;
				return true;
			}
		);
		$box     = $this->render();
		$upgrade = $this->render_upgrade_tab();
		$studio  = $this->render_studio_page();
		$data    = \RSFV\Studio\Studio::get_base_data();
		restore_error_handler();

		$this->assertFalse( Upgrade_Card::offer_is_visible() );
		$this->assertSame( '', trim( $box ) );
		$this->assertStringNotContainsString( 'rsfv-pro-eyebrow', $upgrade );
		$this->assertStringContainsString( '>See PRO plans</a>', $upgrade );
		$this->assertStringNotContainsString( 'Get PRO from', $upgrade );
		$this->assertStringNotContainsString( 'rsfv-studio-sidebar', $studio );
		$this->assertStringNotContainsString( 'BLACKFRIDAY26', $studio . $upgrade );
		$this->assertFalse( $data['showOffer'] );
		$this->assertSame( array(), $errors );

		// The small Video Tools card doesn't depend on the offer date.
		$this->assertSame( ! Upgrade_Card::has_pro(), Upgrade_Card::is_visible() );
	}
}
