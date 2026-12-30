<?php
/**
 * Remove plugin-owned data when explicitly requested.
 *
 * @package Trakaksin
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$trakaksin_cleanup = static function () {
	$trakaksin_settings = get_option( 'trakaksin_settings', array() );
	if ( ! empty( $trakaksin_settings['delete_data'] ) ) {
		delete_option( 'trakaksin_settings' );
	}
	// Transients expire automatically; remove the configured author's cache immediately.
	foreach ( array( 'trakaksin_', 'trakaksin_themes_' ) as $trakaksin_prefix ) {
		$trakaksin_key = $trakaksin_prefix . md5( substr( sanitize_user( $trakaksin_settings['author'] ?? '', true ), 0, 60 ) );
		foreach ( array( '', '_stale', '_lock' ) as $trakaksin_suffix ) {
			delete_transient( $trakaksin_key . $trakaksin_suffix );
		}
	}
	delete_transient( 'trakaksin_core_version' );
};

if ( is_multisite() ) {
	$trakaksin_offset = 0;
	do {
		$trakaksin_sites = get_sites(
			array(
				'fields' => 'ids',
				'number' => 100,
				'offset' => $trakaksin_offset,
			)
		);
		foreach ( $trakaksin_sites as $trakaksin_site ) {
			switch_to_blog( $trakaksin_site );
			$trakaksin_cleanup();
			restore_current_blog();
		}
		$trakaksin_offset += 100;
		$trakaksin_count   = count( $trakaksin_sites );
	} while ( 100 === $trakaksin_count );
} else {
	$trakaksin_cleanup();
}
