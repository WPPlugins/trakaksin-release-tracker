<?php
/**
 * Settings and validation.
 *
 * @package Trakaksin
 */

namespace Trakaksin;

defined( 'ABSPATH' ) || exit;

/** Settings shared by all renderers. */
final class Settings {
	/**
	 * Default configuration.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'author'      => '',
			'type'        => 'plugins',
			'gap_green'   => 90,
			'gap_red'     => 180,
			'consent'     => 1,
			'cache_hours' => 6,
			'date_format' => 'Y-m-d',
			'columns'     => array( 'name', 'version', 'last_updated', 'age', 'rating', 'downloaded', 'active_installs', 'tested', 'support' ),
			'sort'        => 'last_updated',
			'order'       => 'desc',
			'search'      => 1,
			'links'       => 0,
			'page_size'   => 25,
			'delete_data' => 0,
		);
	}

	/**
	 * Read settings.
	 *
	 * @return array
	 */
	public static function get() {
		return wp_parse_args( (array) get_option( 'trakaksin_settings', array() ), self::defaults() );
	}

	/**
	 * Available columns.
	 *
	 * @return array
	 */
	public static function columns() {
		return array(
			'name'            => __( 'Item', 'trakaksin-release-tracker' ),
			'version'         => __( 'Version', 'trakaksin-release-tracker' ),
			'added'           => __( 'Added to directory', 'trakaksin-release-tracker' ),
			'last_updated'    => __( 'Last updated', 'trakaksin-release-tracker' ),
			'age'             => __( 'Release gap (days)', 'trakaksin-release-tracker' ),
			'rating'          => __( 'Rating (out of 5)', 'trakaksin-release-tracker' ),
			'num_ratings'     => __( 'Reviews', 'trakaksin-release-tracker' ),
			'downloaded'      => __( 'Downloads', 'trakaksin-release-tracker' ),
			'active_installs' => __( 'Active installs (approx.)', 'trakaksin-release-tracker' ),
			'requires'        => __( 'Requires WordPress', 'trakaksin-release-tracker' ),
			'tested'          => __( 'Tested up to', 'trakaksin-release-tracker' ),
			'requires_php'    => __( 'Requires PHP', 'trakaksin-release-tracker' ),
			'support'         => __( 'Open support', 'trakaksin-release-tracker' ),
		);
	}

	/**
	 * Validate saved settings or display overrides.
	 *
	 * @param mixed $input Incoming values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input         = is_array( $input ) ? $input : array();
		$out           = self::defaults();
		$out['author'] = substr( sanitize_user( is_scalar( $input['author'] ?? '' ) ? (string) ( $input['author'] ?? '' ) : '', true ), 0, 60 );
		foreach ( array( 'consent', 'search', 'links', 'delete_data' ) as $key ) {
			$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}
		$out['type']        = in_array( $input['type'] ?? '', array( 'plugins', 'themes', 'all' ), true ) ? $input['type'] : 'plugins';
		$out['gap_green']   = max( 1, min( 3650, absint( $input['gap_green'] ?? 90 ) ) );
		$out['gap_red']     = max( $out['gap_green'] + 1, min( 3651, absint( $input['gap_red'] ?? 180 ) ) );
		$out['cache_hours'] = max( 1, min( 168, absint( $input['cache_hours'] ?? 6 ) ) );
		$out['page_size']   = max( 5, min( 100, absint( $input['page_size'] ?? 25 ) ) );
		$out['date_format'] = substr( sanitize_text_field( is_scalar( $input['date_format'] ?? '' ) ? (string) ( $input['date_format'] ?? 'Y-m-d' ) : 'Y-m-d' ), 0, 40 );
		if ( '' === $out['date_format'] ) {
			$out['date_format'] = 'Y-m-d';
		}
		$columns        = $input['columns'] ?? $out['columns'];
		$columns        = is_string( $columns ) ? explode( ',', $columns ) : (array) $columns;
		$columns        = array_filter( $columns, 'is_string' );
		$out['columns'] = array_values( array_intersect( array_keys( self::columns() ), $columns ) );
		if ( ! $out['columns'] ) {
			$out['columns'] = array( 'name', 'version', 'last_updated' );
		}
		$out['sort']  = is_string( $input['sort'] ?? null ) && isset( self::columns()[ $input['sort'] ] ) ? $input['sort'] : 'last_updated';
		$out['order'] = 'asc' === ( $input['order'] ?? '' ) ? 'asc' : 'desc';
		return $out;
	}
}
