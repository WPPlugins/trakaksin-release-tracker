<?php
/**
 * WordPress.org data access with bounded requests and stale fallback.
 *
 * @package Trakaksin
 */

namespace Trakaksin;

defined( 'ABSPATH' ) || exit;

/** Public directory repository. */
final class Repository {
	/**
	 * Fetch an author's portfolio, bounded to 1,000 items per directory.
	 *
	 * @param string $author Directory username.
	 * @param string $type Plugins, themes or all.
	 * @return array|\WP_Error Envelope with items, fetched_at and stale.
	 */
	public function portfolio( $author, $type = 'plugins' ) {
		$type = in_array( $type, array( 'plugins', 'themes', 'all' ), true ) ? $type : 'plugins';
		if ( 'all' === $type ) {
			$plugins = $this->portfolio( $author, 'plugins' );
			$themes  = $this->portfolio( $author, 'themes' );
			if ( is_wp_error( $plugins ) || is_wp_error( $themes ) ) {
				return is_wp_error( $plugins ) ? $plugins : $themes;
			}
			return array(
				'items'      => array_merge( $plugins['items'], $themes['items'] ),
				'fetched_at' => min( $plugins['fetched_at'], $themes['fetched_at'] ),
				'stale'      => $plugins['stale'] || $themes['stale'],
			);
		}
		$settings = Settings::get();
		$author   = substr( sanitize_user( $author, true ), 0, 60 );
		if ( ! $settings['consent'] || '' === $author ) {
			return new \WP_Error( 'trakaksin_setup', __( 'Choose an author and enable WordPress.org requests in the plugin settings.', 'trakaksin-release-tracker' ) );
		}
		$key    = self::cache_key( $author, $type );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$stale = get_transient( $key . '_stale' );
		if ( get_transient( $key . '_lock' ) ) {
			return $this->fallback( $stale );
		}
		set_transient( $key . '_lock', 1, 5 * MINUTE_IN_SECONDS );
		$items = array();
		$pages = 1;
		for ( $page = 1; $page <= $pages; ++$page ) {
			$url      = add_query_arg(
				array(
					'action'  => 'query_' . $type,
					'request' => array(
						'author'   => $author,
						'per_page' => 100,
						'page'     => $page,
						'fields'   => array(
							'sections'                 => false,
							'description'              => false,
							'short_description'        => false,
							'ratings'                  => true,
							'downloaded'               => true,
							'active_installs'          => true,
							'added'                    => true,
							'last_updated'             => true,
							'rating'                   => true,
							'num_ratings'              => true,
							'tested'                   => true,
							'support_threads'          => true,
							'support_threads_resolved' => true,
						),
					),
				),
				'https://api.wordpress.org/' . $type . '/info/1.2/'
			);
			$response = wp_safe_remote_get(
				$url,
				array(
					'timeout'             => 10,
					'redirection'         => 0,
					'limit_response_size' => 2 * MB_IN_BYTES,
					'user-agent'          => 'Trakaksin/' . TRAKAKSIN_VERSION,
				)
			);
			$body     = ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
			if ( ! is_array( $body ) || ! isset( $body[ $type ], $body['info']['pages'] ) || ! is_numeric( $body['info']['pages'] ) || ! is_array( $body[ $type ] ) || count( $body[ $type ] ) > 100 || (int) $body['info']['pages'] > 10 ) {
				return $this->fallback( $stale );
			}
			$pages = max( 1, (int) $body['info']['pages'] );
			foreach ( $body[ $type ] as $plugin ) {
				if ( ! is_array( $plugin ) || empty( $plugin['slug'] ) || ! is_string( $plugin['slug'] ) ) {
					return $this->fallback( $stale );
				}
				$items[] = self::normalize( $plugin, $type );
			}
		}
		$data = array(
			'items'      => $items,
			'fetched_at' => time(),
			'stale'      => false,
		);
		set_transient( $key, $data, $settings['cache_hours'] * HOUR_IN_SECONDS );
		set_transient( $key . '_stale', $data, 14 * DAY_IN_SECONDS );
		delete_transient( $key . '_lock' );
		/**
		 * Fires after a complete portfolio fetch.
		 *
		 * @param string $author Author username.
		 * @param array  $data Normalized envelope.
		 */
		do_action( 'trakaksin_portfolio_fetched', $author, $data, $type );
		return $data;
	}

	/**
	 * Serve an explicitly marked stale result after a failure.
	 *
	 * @param mixed $data Previous envelope.
	 * @return array|\WP_Error
	 */
	private function fallback( $data ) {
		if ( is_array( $data ) ) {
			$data['stale'] = true;
			return $data;
		}
		return new \WP_Error( 'trakaksin_unavailable', __( 'Directory data is temporarily unavailable. Please try again in five minutes.', 'trakaksin-release-tracker' ) );
	}

	/**
	 * Normalize untrusted API values.
	 *
	 * @param array  $raw API record.
	 * @param string $type Directory type.
	 * @return array
	 */
	public static function normalize( array $raw, $type = 'plugins' ) {
		$item = array( 'type' => 'themes' === $type ? 'themes' : 'plugins' );
		foreach ( array( 'slug', 'name', 'version', 'requires', 'tested', 'requires_php', 'added', 'last_updated' ) as $key ) {
			$item[ $key ] = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? sanitize_text_field( (string) $raw[ $key ] ) : '';
		}
		$item['slug'] = sanitize_title( $item['slug'] );
		foreach ( array( 'downloaded', 'active_installs', 'num_ratings', 'support_threads', 'support_threads_resolved' ) as $key ) {
			$item[ $key ] = isset( $raw[ $key ] ) && is_numeric( $raw[ $key ] ) ? max( 0, (int) $raw[ $key ] ) : null;
		}
		$item['rating']  = isset( $raw['rating'] ) && is_numeric( $raw['rating'] ) ? max( 0, min( 5, (float) $raw['rating'] / 20 ) ) : null;
		$item['ratings'] = array();
		foreach ( range( 1, 5 ) as $stars ) {
			$item['ratings'][ $stars ] = isset( $raw['ratings'][ $stars ] ) && is_numeric( $raw['ratings'][ $stars ] ) ? absint( $raw['ratings'][ $stars ] ) : 0;
		}
		if ( 'themes' === $item['type'] ) {
			// The themes query API does not expose these plugin-only metrics.
			foreach ( array( 'added', 'tested', 'support_threads', 'support_threads_resolved' ) as $key ) {
				$item[ $key ] = null;
			}
		}
		$item['updated_timestamp'] = self::timestamp( $item['last_updated'] );
		$item['age']               = $item['updated_timestamp'] ? max( 0, (int) floor( ( time() - $item['updated_timestamp'] ) / DAY_IN_SECONDS ) ) : null;
		$item['support']           = null === $item['support_threads'] || null === $item['support_threads_resolved'] ? null : max( 0, $item['support_threads'] - (int) $item['support_threads_resolved'] );
		return $item;
	}

	/**
	 * Parse API dates in UTC, never infer a version release date.
	 *
	 * @param string $date API date.
	 * @return int
	 */
	public static function timestamp( $date ) {
		if ( ! is_string( $date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}/', $date ) ) {
			return 0;
		}
		try {
			$value  = new \DateTimeImmutable( $date, new \DateTimeZone( 'UTC' ) );
			$errors = \DateTimeImmutable::getLastErrors();
			return $errors && ( $errors['warning_count'] || $errors['error_count'] ) ? 0 : $value->getTimestamp();
		} catch ( \Exception $error ) {
			return 0;
		}
	}

	/**
	 * Clear one known author's cache, including external object caches.
	 *
	 * @param string $author Username.
	 * @return void
	 */
	public static function clear( $author ) {
		foreach ( array( 'plugins', 'themes' ) as $type ) {
			$key = self::cache_key( $author, $type );
			foreach ( array( '', '_stale', '_lock' ) as $suffix ) {
				delete_transient( $key . $suffix );
			}
		}
	}
	/**
	 * Stable cache identity; preserves the original plugin cache key.
	 *
	 * @param string $author Username.
	 * @param string $type Directory type.
	 * @return string
	 */
	private static function cache_key( $author, $type ) {
		return 'trakaksin_' . ( 'themes' === $type ? 'themes_' : '' ) . md5( substr( sanitize_user( $author, true ), 0, 60 ) );
	}

	/**
	 * Latest stable WordPress release, cached for one day; local version fallback.
	 *
	 * @return string
	 */
	public static function wordpress_version() {
		$fallback = get_bloginfo( 'version' );
		if ( ! Settings::get()['consent'] ) {
			return $fallback;
		}
		$cached = get_transient( 'trakaksin_core_version' );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}
		$response = wp_safe_remote_get(
			'https://api.wordpress.org/core/version-check/1.7/',
			array(
				'timeout'             => 5,
				'redirection'         => 0,
				'limit_response_size' => 128 * 1024,
				'user-agent'          => 'Trakaksin/' . TRAKAKSIN_VERSION,
			)
		);
		$body     = ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
		$latest   = '';
		foreach ( (array) ( $body['offers'] ?? array() ) as $offer ) {
			$version = is_array( $offer ) ? ( $offer['current'] ?? '' ) : '';
			if ( is_string( $version ) && preg_match( '/^\d+\.\d+(?:\.\d+)?$/', $version ) && version_compare( $version, $latest ? $latest : '0', '>' ) ) {
				$latest = $version;
			}
		}
		set_transient( 'trakaksin_core_version', $latest ? $latest : $fallback, $latest ? DAY_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
		return $latest ? $latest : $fallback;
	}

	/**
	 * Compare WordPress major release series (for example 7.1 versus 7.2).
	 *
	 * @param string $tested Tested version.
	 * @param string $current Current stable version.
	 * @return bool
	 */
	public static function outdated( $tested, $current ) {
		if ( ! is_string( $tested ) || ! preg_match( '/^(\d+\.\d+)/', $tested, $left ) || ! preg_match( '/^(\d+\.\d+)/', $current, $right ) ) {
			return false;
		}
		return version_compare( $left[1], $right[1], '<' );
	}
}
