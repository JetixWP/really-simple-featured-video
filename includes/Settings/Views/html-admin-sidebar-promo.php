<?php
/**
 * Admin View: the PRO upgrade card in the Settings sidebar.
 *
 * Since 1.6.0 this is one small card that users can dismiss. It shows only on
 * RSFV's own Settings and Video Tools screens.
 *
 * @package RSFV
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

\RSFV\Upgrade_Card::render( 'settings-sidebar' );
