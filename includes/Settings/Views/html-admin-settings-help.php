<?php
/**
 * Admin View: Help Tab Settings
 *
 * @package RSFV
 * @since 0.14.2
 */

namespace RSFV\Settings\views;

?>

<div class="help-content">
	<h1 class="tab-heading"><?php esc_html_e( 'Help and Support', 'rsfv' ); ?></h1>
	<p>
		<?php
		printf(
			wp_kses(
				/* translators: 1: opening anchor tag, 2: closing anchor tag */
				__( 'We try our best to help with every support request for the free plugin. You can ask questions and get assistance by posting to the %1$sWordPress.org support forum%2$s. Because we are a small team, replies there can sometimes be delayed when many people need help at once.', 'rsfv' ),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			),
			'<a href="https://wordpress.org/support/plugin/really-simple-featured-video/" target="_blank" rel="noopener noreferrer">',
			'</a>'
		);
		?>
	</p>
	<p>
		<?php
		printf(
			wp_kses(
				/* translators: 1: opening anchor tag, 2: closing anchor tag */
				__( 'If you need or want urgent support directly from the creator of this plugin, please consider upgrading to a JetixWP license. One-time payment options are available at %1$sJetixWP &gt; Really Simple Featured Video%2$s.', 'rsfv' ),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			),
			'<a href="' . esc_url( RSFV_PLUGIN_PRO_URL . '/?utm_campaign=settings-helptab&utm_source=rsfv-plugin' ) . '" target="_blank" rel="noopener noreferrer">',
			'</a>'
		);
		?>
	</p>

	<p>
		<?php
		printf(
			wp_kses(
				/* translators: 1: opening anchor tag, 2: closing anchor tag */
				__( 'If you\'ve found a bug, please submit an issue at %1$sGitHub%2$s.', 'rsfv' ),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			),
			'<a href="https://github.com/JetixWP/really-simple-featured-video/issues" target="_blank" rel="noopener noreferrer">',
			'</a>'
		);
		?>
	</p>

	<h2 id="rsfv-not-shown"><?php esc_html_e( 'Featured video not shown by your theme', 'rsfv' ); ?></h2>
	<p><?php esc_html_e( 'You see this note because you can edit this post and it has a featured video, but the page finished loading without it. Only people who can edit the post see the note. Visitors don\'t, and the check runs in your browser without sending anything anywhere.', 'rsfv' ); ?></p>
	<p><?php esc_html_e( 'Try these in order:', 'rsfv' ); ?></p>
	<ol>
		<li><?php esc_html_e( 'Theme engine. Under General > Theme Compatibility Engine, pick Auto or your theme. The admin bar shows the engine in use. A PRO engine selected without RSFV PRO falls back to Default.', 'rsfv' ); ?></li>
		<li><?php esc_html_e( 'Post type and display. Under General > Enable Post Types Support, make sure this post type is on. Under Global (posts) or WooCommerce (Shop and category pages), make sure videos are on for that view.', 'rsfv' ); ?></li>
		<li><?php esc_html_e( 'Caches. Clear your page cache, CDN cache and any optimization plugin that delays scripts or lazy-loads iframes, then reload.', 'rsfv' ); ?></li>
		<li><?php esc_html_e( 'Place the video yourself. In a block theme, add the Featured Video block to the template or Query Loop. In any theme, put [rsfv] in the post content. With Elementor or Bricks, use the Featured Video widget or element.', 'rsfv' ); ?></li>
		<li>
			<?php
			printf(
				wp_kses(
					/* translators: 1: opening anchor tag, 2: closing anchor tag */
					__( 'Still not showing? Open a thread in the %1$ssupport forum%2$s with your theme and version, any page builder, your WordPress, WooCommerce and RSFV versions, and a link to a public page that should show the video. Please never post passwords or login details.', 'rsfv' ),
					array(
						'a' => array(
							'href'   => array(),
							'target' => array(),
							'rel'    => array(),
						),
					)
				),
				'<a href="https://wordpress.org/support/plugin/really-simple-featured-video/" target="_blank" rel="noopener noreferrer">',
				'</a>'
			);
			?>
		</li>
	</ol>
</div>
