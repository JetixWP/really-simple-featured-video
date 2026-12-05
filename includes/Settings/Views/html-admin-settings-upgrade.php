<?php
/**
 * Admin View: Upgrade Tab Settings
 *
 * @package RSFV
 * @since 0.56.2
 */

namespace RSFV\Settings\views;

defined( 'ABSPATH' ) || exit;

$rsfv_pro_url     = RSFV_PLUGIN_PRO_URL . '/?utm_campaign=settings-protab&utm_source=rsfv-plugin';
$rsfv_pricing_url = $rsfv_pro_url . '#pricing';
$rsfv_compare_url = $rsfv_pro_url . '#compare';
// Limited Time Offer (decisions 26 to 28): the eyebrow and the 1.5.0 button text while it shows.
$rsfv_offer = \RSFV\Upgrade_Card::offer_is_visible();
/* translators: %s: the offer's last day, like "January 31". */
$rsfv_offer_text = sprintf( __( 'Limited time offer · up to 50%% off · ends %s', 'rsfv' ), \RSFV\Upgrade_Card::offer_end_label() );

$rsfv_pro_features = array(
	array(
		'icon'  => 'dashicons-video-alt3',
		'title' => __( 'Auto generate videos from 20 more templates', 'rsfv' ),
		'desc'  => __( 'Video Studio PRO auto generates featured videos from 20 more templates for shops, blogs, food, real estate, courses, local businesses and more (Recipe, Property listing, Countdown, Coupon code, Podcast episode and others), plus 9:16, 4:5, 60 fps and 4K videos.', 'rsfv' ),
	),
	array(
		'icon'  => 'dashicons-format-audio',
		'title' => __( 'Music, brand kit and every Google Font', 'rsfv' ),
		'desc'  => __( 'Add a soundtrack with fades, save your colors, font and logo once for every new video, pick any Google Font, and upload big videos past your host\'s limit.', 'rsfv' ),
	),
	array(
		'icon'  => 'dashicons-images-alt2',
		'title' => __( 'Make videos in bulk', 'rsfv' ),
		'desc'  => __( 'Tick products or posts on the Video Studio page and auto generate all their videos in one go, each filled from its own title, price and photos.', 'rsfv' ),
	),
	array(
		'icon'  => 'dashicons-chart-area',
		'title' => __( 'Full video analytics', 'rsfv' ),
		'desc'  => __( 'See plays, watch time and completion for every video, keep history beyond 14 days, and export to CSV.', 'rsfv' ),
	),
	array(
		'icon'  => 'dashicons-cart',
		'title' => __( 'WooCommerce gallery control', 'rsfv' ),
		'desc'  => __( 'Pick where the video sits in the product gallery, use your own image as its gallery thumbnail, and set any aspect ratio, such as 21/9 or 4/5. The 16:9, 9:16, 1:1, 4:3 and 3:2 presets are free.', 'rsfv' ),
	),
	array(
		'icon'  => 'dashicons-admin-appearance',
		'title' => __( 'Premium and custom theme support', 'rsfv' ),
		'desc'  => __( 'Works with more premium themes out of the box. Using something unusual? Ask and we will add support.', 'rsfv' ),
	),
	array(
		'icon'  => 'dashicons-controls-play',
		'title' => __( 'Extended autoplay on hover', 'rsfv' ),
		'desc'  => __( 'Preview videos on hover in shop, archive and listing pages, with finer control over how they play.', 'rsfv' ),
	),
	array(
		'icon'  => 'dashicons-sos',
		'title' => __( 'Priority support from the developer', 'rsfv' ),
		'desc'  => __( 'Skip the forum queue. Your questions go straight to the person who builds the plugin, and your feature requests go to the front of the line.', 'rsfv' ),
	),
);

$rsfv_pro_faqs = array(
	array(
		'q' => __( 'Is this a subscription?', 'rsfv' ),
		'a' => __( 'No. You pay once and receive updates for life. There are no renewals and nothing to cancel.', 'rsfv' ),
	),
	array(
		'q' => __( 'Will my current settings and videos carry over?', 'rsfv' ),
		'a' => __( 'Yes. PRO runs alongside the free plugin and adds to it. Nothing is reset or removed when you upgrade.', 'rsfv' ),
	),
	array(
		'q' => __( 'What if PRO does not work for me?', 'rsfv' ),
		'a' => __( 'Ask for a refund within 14 days of purchase and you get your money back, no questions asked.', 'rsfv' ),
	),
);
?>

<div class="upgrade-content">

	<section class="rsfv-pro-hero">
		<?php if ( $rsfv_offer ) : ?>
			<p class="rsfv-pro-eyebrow"><span class="dashicons dashicons-tag rsfv-promo-icon" aria-hidden="true"></span><?php echo esc_html( $rsfv_offer_text ); ?></p>
		<?php endif; ?>
		<h1 class="tab-heading"><?php esc_html_e( 'Get more out of every featured video with RSFV PRO', 'rsfv' ); ?></h1>
		<p class="rsfv-pro-lead"><?php esc_html_e( 'Auto generate richer featured videos with Video Studio PRO, see which videos people watch and for how long, fine-tune how videos look in your store, and get help straight from the developer.', 'rsfv' ); ?></p>
		<div class="rsfv-pro-actions">
			<a href="<?php echo esc_url( $rsfv_pricing_url ); ?>" target="_blank" rel="noopener noreferrer" class="rsfv-button button-primary"><?php echo $rsfv_offer ? esc_html__( 'Get PRO from $59', 'rsfv' ) : esc_html__( 'See PRO plans', 'rsfv' ); ?></a>
			<a href="<?php echo esc_url( $rsfv_compare_url ); ?>" target="_blank" rel="noopener noreferrer" class="rsfv-button button-secondary"><?php esc_html_e( 'Compare free vs PRO', 'rsfv' ); ?></a>
		</div>
		<p class="rsfv-pro-trust">
			<span><span class="dashicons dashicons-yes rsfv-promo-icon" aria-hidden="true"></span><?php esc_html_e( 'One-time payment', 'rsfv' ); ?></span>
			<span><span class="dashicons dashicons-yes rsfv-promo-icon" aria-hidden="true"></span><?php esc_html_e( 'Lifetime updates', 'rsfv' ); ?></span>
			<span><span class="dashicons dashicons-yes rsfv-promo-icon" aria-hidden="true"></span><?php esc_html_e( '14-day money-back guarantee', 'rsfv' ); ?></span>
		</p>
	</section>

	<section class="rsfv-pro-section">
		<h2 class="rsfv-pro-section-title"><?php esc_html_e( 'What you unlock', 'rsfv' ); ?></h2>
		<ul class="rsfv-pro-features">
			<?php foreach ( $rsfv_pro_features as $rsfv_feature ) : ?>
				<li class="rsfv-pro-feature">
					<span class="rsfv-pro-feature__icon dashicons <?php echo esc_attr( $rsfv_feature['icon'] ); ?>" aria-hidden="true"></span>
					<div>
						<h3><?php echo esc_html( $rsfv_feature['title'] ); ?></h3>
						<p><?php echo esc_html( $rsfv_feature['desc'] ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="rsfv-pro-section rsfv-pro-faq">
		<h2 class="rsfv-pro-section-title"><?php esc_html_e( 'Common questions', 'rsfv' ); ?></h2>
		<?php foreach ( $rsfv_pro_faqs as $rsfv_faq ) : ?>
			<details>
				<summary><?php echo esc_html( $rsfv_faq['q'] ); ?></summary>
				<p><?php echo esc_html( $rsfv_faq['a'] ); ?></p>
			</details>
		<?php endforeach; ?>
		<p class="rsfv-pro-contact">
			<?php
			printf(
				wp_kses(
					/* translators: 1: opening anchor tag, 2: closing anchor tag */
					__( 'Still unsure? Email %1$skrishna@jetixwp.com%2$s and I will personally get back to you.', 'rsfv' ),
					array( 'a' => array( 'href' => array() ) )
				),
				'<a href="mailto:krishna@jetixwp.com">',
				'</a>'
			);
			?>
		</p>
	</section>

</div>
