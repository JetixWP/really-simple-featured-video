<?php
/**
 * The PRO upgrade card.
 *
 * @package RSFV
 */

use RSFV\Upgrade_Card;

/**
 * Upgrade card tests.
 */
class Test_RSFV_Upgrade_Card extends RSFV_TestCase {

	/**
	 * Render the card to a string.
	 *
	 * @return string
	 */
	private function render() {
		ob_start();
		Upgrade_Card::render( 'settings-sidebar' );
		return ob_get_clean();
	}

	public function test_admin_sees_the_card() {
		if ( Upgrade_Card::has_pro() ) {
			$this->markTestSkipped( 'PRO is active.' );
		}

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$this->assertTrue( Upgrade_Card::is_visible() );
		$html = $this->render();
		$this->assertStringContainsString( 'rsfv-upgrade-card__dismiss', $html );
		$this->assertStringContainsString( 'utm_campaign=settings-sidebar', $html );
	}

	public function test_card_has_no_checkout_links_or_deadlines() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$html = $this->render();

		$this->assertStringNotContainsString( 'checkout.freemius.com', $html );
		$this->assertStringNotContainsString( 'coupon', $html );
		$this->assertStringNotContainsString( 'Ends ', $html );
	}

	public function test_non_admins_never_see_the_card() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertFalse( Upgrade_Card::is_visible() );
		$this->assertSame( '', trim( $this->render() ) );
	}

	public function test_dismissed_card_stays_hidden_for_that_user() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		// What WordPress reads after setUserSetting() in the browser.
		$GLOBALS['_updated_user_settings'] = array( Upgrade_Card::SETTING => Upgrade_Card::HIDDEN ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$this->assertFalse( Upgrade_Card::is_visible() );
		$this->assertSame( '', trim( $this->render() ) );
	}

	public function test_setting_name_survives_wordpress_sanitising() {
		$this->assertSame( Upgrade_Card::SETTING, preg_replace( '/[^A-Za-z0-9_-]+/', '', Upgrade_Card::SETTING ) );
		$this->assertSame( Upgrade_Card::HIDDEN, preg_replace( '/[^A-Za-z0-9_-]+/', '', Upgrade_Card::HIDDEN ) );
	}

	public function test_rsfv_adds_no_admin_notices() {
		foreach ( array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' ) as $hook ) {
			$callbacks = $GLOBALS['wp_filter'][ $hook ]->callbacks ?? array();

			foreach ( $callbacks as $priority => $items ) {
				foreach ( $items as $item ) {
					$function = $item['function'];
					$owner    = is_array( $function ) ? ( is_object( $function[0] ) ? get_class( $function[0] ) : (string) $function[0] ) : ( is_string( $function ) ? $function : '' );

					if ( $function instanceof Closure ) {
						$reflection = new ReflectionFunction( $function );
						$owner      = (string) $reflection->getFileName();
					}

					$this->assertDoesNotMatchRegularExpression( '#^RSFV\\\\|really-simple-featured-video/includes#', $owner, "RSFV hooks $hook" );
				}
			}
		}
	}

	public function test_studio_page_has_no_upgrade_card() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		if ( ! class_exists( '\RSFV\Studio\Admin_Page' ) ) {
			require_once RSFV_PLUGIN_DIR . 'includes/Studio/class-admin-page.php';
		}

		// Video Studio has the Limited Time Offer box (decision 26), never the dismissible card.
		$page = ( new ReflectionClass( '\RSFV\Studio\Admin_Page' ) )->newInstanceWithoutConstructor();
		ob_start();
		$page->render();
		$html = (string) ob_get_clean();
		$this->assertStringNotContainsString( 'rsfv-upgrade-card', $html );
		$this->assertStringNotContainsString( 'Upgrade_Card::render', (string) file_get_contents( RSFV_PLUGIN_DIR . 'includes/Studio/class-admin-page.php' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	public function test_tools_data_carries_the_card() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$data = \RSFV\Tools\Admin_Tools::get_localized_data();

		$this->assertArrayHasKey( 'upgradeCard', $data );
		$this->assertSame( Upgrade_Card::SETTING, $data['upgradeCard']['setting'] );
		$this->assertStringContainsString( 'utm_campaign=tools-sidebar', $data['upgradeCard']['url'] );
	}
}
