<?php
/**
 * Admin View: the Limited Time Offer box in the Settings and Video Studio sidebars.
 *
 * The 1.5.0 promo box, back since 2.1.0 (brief decisions 23 and 26), in the
 * places 1.5.0 showed it: the Settings sidebar on every tab, and the Video Studio
 * page sidebar. Administrators without PRO only, until the offer's end date
 * (Upgrade_Card::offer_end_date(), decision 28), not dismissible. Video Tools
 * keeps the small PRO card.
 *
 * Set $rsfv_promo_studio to true before including it from Video Studio.
 *
 * @package RSFV
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! \RSFV\Upgrade_Card::offer_is_visible() ) {
	return;
}

$rsfv_pro_url            = 'https://jetixwp.com/plugins/really-simple-featured-video/?utm_campaign=' . ( empty( $rsfv_promo_studio ) ? 'settings-sidebar' : 'studio-sidebar' ) . '&utm_source=rsfv-plugin';
$rsfv_checkout_url       = 'https://checkout.freemius.com/plugin/8537/plan/37071/licenses/%s/?billing_cycle=lifetime&coupon=BLACKFRIDAY26&hide_coupon=true';
$rsfv_checkout_single    = sprintf( $rsfv_checkout_url, '1' );
$rsfv_checkout_unlimited = sprintf( $rsfv_checkout_url, 'unlimited' );
/* translators: %s: the offer's last day, like "January 31". */
$rsfv_offer_ends = sprintf( __( 'Ends %s', 'rsfv' ), \RSFV\Upgrade_Card::offer_end_label() );
?>
					<div class="upgrade-box rsfv-bf">
						<div class="rsfv-bf__deal">
							<p class="rsfv-bf__top">
								<span class="rsfv-bf__eyebrow"><?php esc_html_e( 'Limited Time Offer', 'rsfv' ); ?></span>
								<span class="rsfv-bf__badge"><?php esc_html_e( 'Up to 50% off', 'rsfv' ); ?></span>
							</p>
							<h3 class="rsfv-bf__title"><?php esc_html_e( 'RSFV PRO for life, from $59', 'rsfv' ); ?></h3>
							<p class="rsfv-bf__ends"><span class="dashicons dashicons-clock" aria-hidden="true"></span><?php echo esc_html( $rsfv_offer_ends ); ?></p>
							<ul class="rsfv-bf__plans">
								<li>
									<a class="rsfv-bf__plan is-best" href="<?php echo esc_url( $rsfv_checkout_unlimited ); ?>" target="_blank" rel="noopener noreferrer">
										<span class="rsfv-bf__plan-info">
											<span class="rsfv-bf__plan-name"><?php esc_html_e( 'Unlimited sites', 'rsfv' ); ?></span>
											<span class="rsfv-bf__plan-tag"><?php esc_html_e( 'Best value · save 50%', 'rsfv' ); ?></span>
										</span>
										<span class="rsfv-bf__amounts"><s><span class="screen-reader-text"><?php esc_html_e( 'Regular price', 'rsfv' ); ?></span>$199</s> <strong><span class="screen-reader-text"><?php esc_html_e( 'Offer price', 'rsfv' ); ?></span>$99</strong></span>
									</a>
								</li>
								<li>
									<a class="rsfv-bf__plan" href="<?php echo esc_url( $rsfv_checkout_single ); ?>" target="_blank" rel="noopener noreferrer">
										<span class="rsfv-bf__plan-info">
											<span class="rsfv-bf__plan-name"><?php esc_html_e( 'Single site', 'rsfv' ); ?></span>
											<span class="rsfv-bf__plan-tag"><?php esc_html_e( 'Save 34%', 'rsfv' ); ?></span>
										</span>
										<span class="rsfv-bf__amounts"><s><span class="screen-reader-text"><?php esc_html_e( 'Regular price', 'rsfv' ); ?></span>$89</s> <strong><span class="screen-reader-text"><?php esc_html_e( 'Offer price', 'rsfv' ); ?></span>$59</strong></span>
									</a>
								</li>
							</ul>
							<a class="button rsfv-bf__cta" href="<?php echo esc_url( $rsfv_checkout_unlimited ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Claim 50% off', 'rsfv' ); ?></a>
							<p class="rsfv-bf__fine"><?php esc_html_e( 'One-time payment · lifetime updates · no renewals', 'rsfv' ); ?></p>
							<p class="rsfv-bf__fine"><span class="dashicons dashicons-lock" aria-hidden="true"></span><?php esc_html_e( 'Secure checkout · 14-day money-back guarantee', 'rsfv' ); ?></p>
						</div>
						<div>
							<p class="desc"><strong><?php esc_html_e( 'What PRO adds', 'rsfv' ); ?></strong></p>
							<ul class="rsfv-upgrade-features">
								<li><strong><?php esc_html_e( 'Video Studio PRO', 'rsfv' ); ?></strong> — <?php esc_html_e( 'auto generate videos from 20 more templates, in vertical and 4K sizes, with music, a brand kit, every Google Font, and for many entries at once', 'rsfv' ); ?></li>
								<li><strong><?php esc_html_e( 'Priority support', 'rsfv' ); ?></strong> — <?php esc_html_e( 'direct help from the developer', 'rsfv' ); ?></li>
								<li><strong><?php esc_html_e( 'Full video analytics', 'rsfv' ); ?></strong> — <?php esc_html_e( 'history beyond 14 days, watch time, completion, CSV export', 'rsfv' ); ?></li>
								<li><strong><?php esc_html_e( 'WooCommerce controls', 'rsfv' ); ?></strong> — <?php esc_html_e( 'video position in the gallery, custom aspect ratio, gallery thumbnail', 'rsfv' ); ?></li>
								<li><strong><?php esc_html_e( 'Autoplay on hover', 'rsfv' ); ?></strong> — <?php esc_html_e( 'extended controls for listings and shops', 'rsfv' ); ?></li>
								<li><strong><?php esc_html_e( 'Premium and custom themes', 'rsfv' ); ?></strong> — <?php esc_html_e( 'more supported, compatibility on request', 'rsfv' ); ?></li>
							</ul>
							<p class="rsfv-upgrade-compare"><a href="<?php echo esc_url( $rsfv_pro_url . '#compare' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Compare free vs PRO →', 'rsfv' ); ?></a></p>
						</div>

						<div class="rsfv-upgrade-founder">
							<p><em>If you like our free plugin, you will absolutely love the PRO version. Thank you for using RSFV again, you are not just any supporter but truly the founders of our small business.</em></p>
							<p><strong>Krishna</strong>, Founder and Lead Developer</p>

							<p><strong>Have questions?</strong> Send them at <a href="mailto:krishna@jetixwp.com">krishna@jetixwp.com</a>, and I will personally get back to you at the earliest :)</p>

						</div>
					</div>
