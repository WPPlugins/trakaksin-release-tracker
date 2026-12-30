<?php
/**
 * Plugin composition and registration.
 *
 * @package Trakaksin
 */

namespace Trakaksin;

defined( 'ABSPATH' ) || exit;

/** Bootstrap. */
final class Plugin {
	/**
	 * Register features.
	 *
	 * @return void
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'styles' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'styles' ) );
		( new Admin() )->boot();
		/** Fires when the free plugin API is ready. */
		do_action( 'trakaksin_loaded' );
	}

	/**
	 * Version a bundled asset by plugin version and file time, so a changed file
	 * always gets a new URL and browsers never keep an outdated copy.
	 *
	 * @param string $path Asset path relative to the plugin folder.
	 * @return string
	 */
	private static function asset_version( $path ) {
		$file = dirname( TRAKAKSIN_FILE ) . '/' . $path;
		return file_exists( $file ) ? TRAKAKSIN_VERSION . '.' . filemtime( $file ) : TRAKAKSIN_VERSION;
	}

	/**
	 * Register local assets, shortcodes and a dynamic block.
	 *
	 * @return void
	 */
	public static function register() {
		$url = plugin_dir_url( TRAKAKSIN_FILE );
		wp_register_script( 'trakaksin-datatables', $url . 'assets/vendor/datatables/datatables.net/js/dataTables.min.js', array(), '3.1.8', true );
		wp_register_script( 'trakaksin-responsive', $url . 'assets/vendor/datatables/datatables.net-responsive/js/dataTables.responsive.min.js', array( 'trakaksin-datatables' ), '4.1.1', true );
		wp_register_style( 'trakaksin-datatables', $url . 'assets/vendor/datatables/scoped.min.css', array(), self::asset_version( 'assets/vendor/datatables/scoped.min.css' ) );
		wp_register_style( 'trakaksin-portfolio', $url . 'assets/portfolio.css', array( 'trakaksin-datatables' ), self::asset_version( 'assets/portfolio.css' ) );
		wp_register_script( 'trakaksin-portfolio', $url . 'assets/portfolio.js', array( 'wp-i18n', 'trakaksin-responsive' ), self::asset_version( 'assets/portfolio.js' ), true );
		wp_set_script_translations( 'trakaksin-portfolio', 'trakaksin-release-tracker', dirname( TRAKAKSIN_FILE ) . '/languages' );
		wp_register_script( 'trakaksin-editor', $url . 'assets/editor.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), self::asset_version( 'assets/editor.js' ), true );
		wp_set_script_translations( 'trakaksin-editor', 'trakaksin-release-tracker', dirname( TRAKAKSIN_FILE ) . '/languages' );
		wp_register_style( 'trakaksin-editor', $url . 'assets/editor.css', array(), self::asset_version( 'assets/editor.css' ) );
		$renderer = new Renderer();
		add_shortcode( 'trakaksin', array( $renderer, 'render' ) );
		add_shortcode( 'trakaksin_reviews', array( $renderer, 'reviews' ) );
		register_block_type( dirname( TRAKAKSIN_FILE ) . '/assets', array( 'render_callback' => array( $renderer, 'block' ) ) );
	}
	/**
	 * Load the scoped styles in the head only where they are used: the plugin's own
	 * admin screens and singular front-end views whose content holds the block or a
	 * shortcode. Other places (widgets, archives) still get them when the output renders.
	 *
	 * @return void
	 */
	public static function styles() {
		if ( is_admin() ) {
			$screen = get_current_screen();
			if ( $screen && in_array( $screen->id, array( 'toplevel_page_trakaksin', 'trakaksin_page_trakaksin-settings' ), true ) ) {
				wp_enqueue_style( 'trakaksin-portfolio' );
			}
			return;
		}
		$post = is_singular() ? get_post() : null;
		if ( $post && ( has_block( 'trakaksin/portfolio', $post ) || has_shortcode( $post->post_content, 'trakaksin' ) || has_shortcode( $post->post_content, 'trakaksin_reviews' ) ) ) {
			wp_enqueue_style( 'trakaksin-portfolio' );
		}
	}
}
