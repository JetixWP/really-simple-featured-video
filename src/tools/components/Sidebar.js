/**
 * Sidebar Component
 *
 * @package RSFV
 */

import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

const Sidebar = () => {
	const card = window.rsfvTools?.upgradeCard || {};
	const [ showCard, setShowCard ] = useState( !! card.show );

	// Remember the dismissal per user with WordPress's own UI settings.
	const dismissCard = () => {
		if ( 'function' === typeof window.setUserSetting ) {
			window.setUserSetting( card.setting, card.hiddenValue );
		}
		setShowCard( false );
	};

	return (
		<div className="rsfv-sidebar">
			<div className="rsfv-sidebar-panel">
				<h3 className="rsfv-sidebar-title">
					<span
						className="dashicons dashicons-info-outline rsfv-promo-icon"
						aria-hidden="true"
					/>
					{ __( 'Important Note', 'rsfv' ) }
				</h3>
				<p>
					{ __(
						'If Featured Videos are not working with your theme, try selecting a supported',
						'rsfv'
					) }{ ' ' }
					<a href={ `${ window.rsfvTools?.settingsUrl || '#' }` }>
						{ __( 'Theme Compatibility Engine', 'rsfv' ) }
					</a>{ ' ' }
					{ __( 'in Settings.', 'rsfv' ) }
				</p>

				<p>
					{ __(
						'If your theme is not listed and the issue persists, submit a request on our GitHub repository. Please note that PRO subscribers receive priority support over GitHub requests, which supports the continuous development of the plugin.',
						'rsfv'
					) }
				</p>

				<div className="rsfv-sidebar-actions">
					<a
						className="button button-primary"
						href={ `${ window.rsfvTools?.settingsUrl || '#' }` }
					>
						{ __( 'Go to Settings', 'rsfv' ) }
					</a>
					<a
						className="button button-secondary"
						href="https://github.com/JetixWP/really-simple-featured-video/issues"
						target="_blank"
						rel="noopener noreferrer"
					>
						{ __( 'File a Request', 'rsfv' ) }
					</a>
				</div>
			</div>

			{ showCard && (
				<div className="rsfv-sidebar-panel rsfv-upgrade-card">
					<button
						type="button"
						className="rsfv-upgrade-card__dismiss"
						onClick={ dismissCard }
					>
						<span
							className="dashicons dashicons-no-alt"
							aria-hidden="true"
						/>
						<span className="screen-reader-text">
							{ card.dismiss }
						</span>
					</button>
					<h3 className="rsfv-upgrade-card__title">{ card.title }</h3>
					<p>{ card.text }</p>
					<p className="rsfv-upgrade-card__actions">
						<a
							href={ card.url }
							className="button button-secondary"
							target="_blank"
							rel="noopener noreferrer"
						>
							{ card.cta }
							<span className="screen-reader-text">
								{ __( '(opens in a new tab)', 'rsfv' ) }
							</span>
						</a>
					</p>
				</div>
			) }

			<div className="rsfv-sidebar-panel">
				<h3 className="rsfv-sidebar-title">
					{ __( 'Quick Tips', 'rsfv' ) }
				</h3>
				<ul className="rsfv-sidebar-tips">
					<li>
						{ __(
							'Click on a thumbnail to set or change the featured image.',
							'rsfv'
						) }
					</li>
					<li>
						{ __(
							'Use the video type dropdown to switch between self-hosted and embed videos.',
							'rsfv'
						) }
					</li>
					<li>
						{ __(
							'Set a poster image for self-hosted videos to display before playback.',
							'rsfv'
						) }
					</li>
					<li>
						{ __(
							'Search for posts by title using the search field above.',
							'rsfv'
						) }
					</li>
				</ul>
			</div>

			<div className="rsfv-sidebar-panel">
				<h3 className="rsfv-sidebar-title">
					{ __( 'Keyboard Shortcuts', 'rsfv' ) }
				</h3>
				<ul className="rsfv-sidebar-shortcuts">
					<li>
						<kbd>Enter</kbd>
						<span>{ __( 'Submit search', 'rsfv' ) }</span>
					</li>
					<li>
						<kbd>Esc</kbd>
						<span>{ __( 'Close media modal', 'rsfv' ) }</span>
					</li>
				</ul>
			</div>
		</div>
	);
};

export default Sidebar;
