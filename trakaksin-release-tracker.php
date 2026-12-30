<?php
/**
 * Plugin Name: Trakaksin - Release Tracker
 * Description: Plugin and theme tracker for developers. Display a WordPress.org author's plugins and themes with accurate update dates, ratings and support statistics.
 * Version: 0.1.2
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: InfinityTechCare Team
 * Author URI: https://profiles.wordpress.org/infinitytechcare/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: trakaksin-release-tracker
 * Domain Path: /languages
 *
 * @package Trakaksin
 */

defined( 'ABSPATH' ) || exit;

define( 'TRAKAKSIN_VERSION', '0.1.2' );
define( 'TRAKAKSIN_FILE', __FILE__ );
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Trakaksin\\';
		if ( 0 === strpos( $class_name, $prefix ) ) {
			$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
			if ( is_file( $file ) ) {
				require_once $file;
			}
		}
	}
);
add_action( 'plugins_loaded', array( 'Trakaksin\\Plugin', 'boot' ) );
