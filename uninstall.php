<?php
/**
 * Remove analytics tables when the plugin is deleted.
 *
 * @package RSFV
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove analytics data from the current site.
 *
 * @return void
 */
function rsfv_uninstall_site() {
	global $wpdb;

	$videos = $wpdb->prefix . 'rsfv_videos';
	$stats  = $wpdb->prefix . 'rsfv_stats_daily';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Uninstall drops this plugin's analytics tables. Names are prefixed constants.
	$wpdb->query( "DROP TABLE IF EXISTS {$videos}" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Uninstall drops this plugin's analytics tables. Names are prefixed constants.
	$wpdb->query( "DROP TABLE IF EXISTS {$stats}" );

	delete_option( 'rsfv_analytics_backfill' );
	wp_clear_scheduled_hook( 'rsfv_analytics_prune' );

	// 2.1.0: cached video facts, local posters and the install marker.
	delete_post_meta_by_key( '_rsfv_meta_cache' );
	delete_option( 'rsfv_install_version' );
	delete_transient( 'rsfv_has_embed_posts' );

	$crons = _get_cron_array();

	if ( is_array( $crons ) ) {
		foreach ( $crons as $events ) {
			foreach ( (array) ( $events['rsfv_refresh_meta_cache'] ?? array() ) as $event ) {
				wp_clear_scheduled_hook( 'rsfv_refresh_meta_cache', $event['args'] );
			}
		}
	}

	$uploads = wp_upload_dir( null, false );

	if ( empty( $uploads['error'] ) ) {
		$posters = trailingslashit( $uploads['basedir'] ) . 'rsfv-posters';

		global $wp_filesystem;

		if ( is_dir( $posters ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';

			if ( WP_Filesystem() ) {
				$wp_filesystem->rmdir( $posters, true );
			}
		}
	}

	$options = get_option( 'rsfv_options' );

	if ( is_array( $options ) ) {
		unset( $options['analytics_enabled'], $options['analytics_ignore_editors'], $options['analytics_retention'] );
		update_option( 'rsfv_options', $options );
	}
}

// Deleting a plugin removes it from the whole network, so every site's data goes with it.
if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $rsfv_site_id ) {
		switch_to_blog( (int) $rsfv_site_id );
		rsfv_uninstall_site();
		restore_current_blog();
	}
} else {
	rsfv_uninstall_site();
}
