<?php
/**
 * Plugin Name: RSFV e2e AI stand-in
 * Description: Test only. Stands in for a connected AI provider so "Write video details" can be tested without one. Copied into mu-plugins by the e2e spec and removed after it.
 *
 * Mode from the rsfv_e2e_ai option:
 * - ok (default): WordPress's own wp_supports_ai() decides; the draft is fixed example text.
 * - noai:  wp_supports_ai is false.
 * - gone:  the button shows, but the provider is gone when the request runs.
 * - fail:  the provider answers "too many requests".
 * - yoast: pretends Yoast Video SEO is active.
 *
 * @package RSFV
 */

defined( 'ABSPATH' ) || exit;

$rsfv_e2e_mode = (string) get_option( 'rsfv_e2e_ai', 'ok' );

if ( 'noai' === $rsfv_e2e_mode ) {
	add_filter( 'wp_supports_ai', '__return_false' );
}

if ( 'yoast' === $rsfv_e2e_mode && ! defined( 'WPSEO_VIDEO_VERSION' ) ) {
	define( 'WPSEO_VIDEO_VERSION', '0.0-e2e' );
}

// No provider is connected here: stand in for "a provider can write text", keep core's wp_supports_ai() check.
add_filter(
	'rsfv_write_video_details_available',
	static function () use ( $rsfv_e2e_mode ) {
		if ( 'gone' === $rsfv_e2e_mode && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}
		return function_exists( 'wp_supports_ai' ) && wp_supports_ai();
	}
);

add_filter(
	'rsfv_write_video_details_pre_draft',
	static function () use ( $rsfv_e2e_mode ) {
		if ( 'fail' === $rsfv_e2e_mode ) {
			return new WP_Error( 'prompt_client_error', 'Too many requests.', array( 'status' => 429 ) );
		}
		// Example text, not model output.
		return '{"title":"Example draft title","description":"Example draft description for the e2e test."}';
	}
);
