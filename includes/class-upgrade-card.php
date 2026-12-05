<?php
/**
 * The PRO upgrade card shown in the Settings and Video Tools sidebars.
 *
 * One small card, only on RSFV's own screens, only for administrators of
 * sites without PRO, and gone for good once a user dismisses it.
 *
 * Dismissal uses WordPress's own per-user UI settings (setUserSetting() in
 * JS, get_user_setting() in PHP), the same store that remembers things like
 * the collapsed admin menu. RSFV adds no option, meta key or AJAX endpoint.
 *
 * @package RSFV
 */

namespace RSFV;

defined( 'ABSPATH' ) || exit;

/**
 * Class Upgrade_Card
 *
 * @since 1.6.0
 */
class Upgrade_Card {
	/**
	 * Name of the per-user UI setting. Letters only, so WordPress's cookie
	 * sanitising keeps it intact.
	 *
	 * @var string
	 */
	const SETTING = 'rsfvupgradecard';

	/**
	 * Setting value that hides the card.
	 *
	 * @var string
	 */
	const HIDDEN = 'hidden';

	/**
	 * Last day of the Limited Time Offer, in the site's time zone (brief decision 28).
	 *
	 * @var string
	 */
	const OFFER_END_DATE = '2027-01-31';

	/**
	 * Whether PRO is active.
	 *
	 * @return bool
	 */
	public static function has_pro() {
		return defined( 'RSFV_PRO_VERSION' ) || class_exists( '\RSFV_Pro\Plugin', false );
	}

	/**
	 * Whether the current user should see the card.
	 *
	 * @return bool
	 */
	public static function is_visible() {
		$visible = ! self::has_pro()
			&& current_user_can( 'manage_options' )
			&& self::HIDDEN !== get_user_setting( self::SETTING, '' );

		/**
		 * Filters whether the PRO upgrade card is shown.
		 *
		 * @since 1.6.0
		 *
		 * @param bool $visible Whether the card is shown.
		 */
		return (bool) apply_filters( 'rsfv_show_upgrade_card', $visible );
	}

	/**
	 * Whether the current user should see the Limited Time Offer box in the Settings sidebar.
	 *
	 * Administrators without PRO. Not dismissible, so the card's dismissal doesn't hide it.
	 *
	 * @since 2.1.0
	 *
	 * @return bool
	 */
	public static function offer_is_visible() {
		$visible = ! self::has_pro()
			&& current_user_can( 'manage_options' )
			&& wp_date( 'Y-m-d' ) <= self::offer_end_date();

		/**
		 * Filters whether the Limited Time Offer box shows in the Settings sidebar.
		 *
		 * @since 2.1.0
		 *
		 * @param bool $visible Whether the box is shown.
		 */
		return (bool) apply_filters( 'rsfv_show_offer_box', $visible );
	}

	/**
	 * Last day of the offer (Y-m-d, site time zone). The offer shows through the end of that day.
	 *
	 * @since 2.1.0
	 *
	 * @return string
	 */
	public static function offer_end_date() {
		/**
		 * Filters the last day of the Limited Time Offer.
		 *
		 * @since 2.1.0
		 *
		 * @param string $date Date as Y-m-d, in the site's time zone.
		 */
		$date = (string) apply_filters( 'rsfv_offer_end_date', self::OFFER_END_DATE );

		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : self::OFFER_END_DATE;
	}

	/**
	 * The offer's last day for people, like "January 31", in the site's language.
	 *
	 * @since 2.1.0
	 *
	 * @return string
	 */
	public static function offer_end_label() {
		$end = date_create_immutable( self::offer_end_date() . ' 12:00:00', wp_timezone() );

		/* translators: Date format for the offer's last day, see https://www.php.net/manual/datetime.format.php */
		return $end ? (string) wp_date( __( 'F j', 'rsfv' ), $end->getTimestamp() ) : '';
	}

	/**
	 * Pricing page URL with a campaign tag.
	 *
	 * @param string $campaign Campaign name.
	 *
	 * @return string
	 */
	public static function get_url( $campaign ) {
		return add_query_arg(
			array(
				'utm_campaign' => sanitize_key( $campaign ),
				'utm_source'   => 'rsfv-plugin',
			),
			RSFV_PLUGIN_PRO_URL . '/'
		) . '#pricing';
	}

	/**
	 * Text of the card, shared by the PHP and React versions.
	 *
	 * @param string $campaign Campaign name.
	 *
	 * @return array
	 */
	public static function get_data( $campaign ) {
		return array(
			'show'        => self::is_visible(),
			'setting'     => self::SETTING,
			'hiddenValue' => self::HIDDEN,
			'url'         => self::get_url( $campaign ),
			'title'       => __( 'Want more from RSFV?', 'rsfv' ),
			'text'        => __( 'RSFV PRO adds video position in the product gallery, 20 more Video Studio templates, full video analytics, a custom aspect ratio and gallery thumbnail, more supported themes and priority support.', 'rsfv' ),
			'cta'         => __( 'See PRO plans', 'rsfv' ),
			'dismiss'     => __( 'Dismiss', 'rsfv' ),
		);
	}

	/**
	 * Print the card.
	 *
	 * @param string $campaign Campaign name.
	 *
	 * @return void
	 */
	public static function render( $campaign ) {
		$data = self::get_data( $campaign );

		if ( ! $data['show'] ) {
			return;
		}
		?>
		<div class="upgrade-box rsfv-upgrade-card" data-rsfv-setting="<?php echo esc_attr( $data['setting'] ); ?>" data-rsfv-hidden="<?php echo esc_attr( $data['hiddenValue'] ); ?>">
			<button type="button" class="rsfv-upgrade-card__dismiss">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
				<span class="screen-reader-text"><?php echo esc_html( $data['dismiss'] ); ?></span>
			</button>
			<h3 class="rsfv-upgrade-card__title"><?php echo esc_html( $data['title'] ); ?></h3>
			<p class="desc"><?php echo esc_html( $data['text'] ); ?></p>
			<p class="rsfv-upgrade-card__actions">
				<a class="button button-secondary" href="<?php echo esc_url( $data['url'] ); ?>" target="_blank" rel="noopener noreferrer">
					<?php echo esc_html( $data['cta'] ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'rsfv' ); ?></span>
				</a>
			</p>
		</div>
		<?php
	}
}
