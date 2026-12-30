<?php
/**
 * Accessible portfolio presentation.
 *
 * @package Trakaksin
 */

namespace Trakaksin;

defined( 'ABSPATH' ) || exit;

/** Shortcode and block renderer. */
final class Renderer {
	/**
	 * Render a directory portfolio.
	 *
	 * @param array $atts Display attributes.
	 * @return string
	 */
	public function render( $atts = array() ) {
		$atts = is_array( $atts ) ? $atts : array();
		if ( ! isset( $atts['author'] ) && isset( $atts['user'] ) ) {
			$atts['author'] = $atts['user'];
		}
		if ( ! isset( $atts['type'] ) || 'free' === $atts['type'] ) {
			if ( isset( $atts['for'] ) ) {
				$atts['type'] = $atts['for'];
			} else {
				unset( $atts['type'] );
			}
		}
		foreach ( array( 'author', 'type', 'sort', 'order' ) as $key ) {
			if ( isset( $atts[ $key ] ) && '' === $atts[ $key ] ) {
				unset( $atts[ $key ] );
			}
		}
		$options = Settings::sanitize( array_merge( Settings::get(), $atts ) );
		if ( '' === $options['author'] ) {
			return current_user_can( 'manage_options' ) ? '<p role="status">' . esc_html__( 'Set a WordPress.org author in Trakaksin settings or add author="username" to [trakaksin].', 'trakaksin-release-tracker' ) . '</p>' : '';
		}
		$data = ( new Repository() )->portfolio( $options['author'], $options['type'] );
		if ( is_wp_error( $data ) ) {
			return '<p role="status">' . esc_html( $data->get_error_message() ) . '</p>';
		}
		return $this->table( $data, $options );
	}

	/**
	 * Render the Developer Portfolio block inside the standard block wrapper, which
	 * carries the alignment (wide/full) and other block support classes.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function block( $attributes = array() ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		unset( $attributes['align'], $attributes['className'] );
		$html = $this->render( $attributes );
		if ( '' === $html ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * Render normalized rows, also used by extensions and the admin overview.
	 *
	 * @param array $data Envelope.
	 * @param array $options Validated display settings; attention enables the admin panel.
	 * @return string
	 */
	public function table( array $data, array $options ) {
		wp_enqueue_style( 'trakaksin-portfolio' );
		wp_enqueue_script( 'trakaksin-portfolio' );
		$options = array_merge( Settings::defaults(), $options );
		/** Filter normalized display records; never output HTML here. */
		$items = apply_filters( 'trakaksin_display_items', $data['items'], $options );
		foreach ( $items as &$item ) {
			$item['age'] = ! empty( $item['updated_timestamp'] ) ? max( 0, (int) floor( ( time() - $item['updated_timestamp'] ) / DAY_IN_SECONDS ) ) : null;
		}
		unset( $item );
		usort(
			$items,
			static function ( $a, $b ) use ( $options ) {
				$key    = 'last_updated' === $options['sort'] ? 'updated_timestamp' : $options['sort'];
				$left   = $a[ $key ] ?? '';
				$right  = $b[ $key ] ?? '';
				$result = is_numeric( $left ) && is_numeric( $right ) ? $left <=> $right : strnatcasecmp( (string) $left, (string) $right );
				return 'asc' === $options['order'] ? $result : -$result;
			}
		);
		$current = $items ? Repository::wordpress_version() : get_bloginfo( 'version' );
		$labels  = Settings::columns();
		$sort    = array_search( $options['sort'], $options['columns'], true );
		/** Filter action-name => label pairs. Extensions handle their own buttons. */
		$actions = apply_filters( 'trakaksin_table_actions', array(), $options );
		ob_start();
		?>
		<div class="trakaksin-portfolio" data-page-size="<?php echo esc_attr( $options['page_size'] ); ?>" data-search="<?php echo esc_attr( $options['search'] ); ?>" data-sort-column="<?php echo esc_attr( false === $sort ? -1 : $sort + 1 ); ?>" data-sort-order="<?php echo esc_attr( $options['order'] ); ?>">
			<p class="trakaksin-meta trakaksin-fetched"><?php echo esc_html( sprintf( /* translators: %s: date and time of oldest successful retrieval in the snapshot. */ __( 'Last fetched: %s', 'trakaksin-release-tracker' ), wp_date( $options['date_format'] . ' H:i T', $data['fetched_at'] ) ) ); ?></p>
			<?php echo self::summary( $items ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by summary. ?>
			<?php if ( ! empty( $data['stale'] ) ) : ?>
				<p class="trakaksin-notice" role="status"><?php esc_html_e( 'The directory could not be reached. Showing previously cached data.', 'trakaksin-release-tracker' ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $options['attention'] ) && current_user_can( 'manage_options' ) ) : ?>
				<?php echo self::attention( $items, $options, $current ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by attention. ?>
			<?php endif; ?>
			<?php if ( ! $items ) : ?>
				<p><?php esc_html_e( 'No items found for this author.', 'trakaksin-release-tracker' ); ?></p>
			<?php else : ?>
				<?php if ( ! empty( $options['type_filter'] ) ) : ?>
			<div class="trakaksin-type-filter" role="group" aria-label="<?php esc_attr_e( 'Portfolio type', 'trakaksin-release-tracker' ); ?>" hidden>
					<?php
					foreach ( array(
						'all'     => __( 'All', 'trakaksin-release-tracker' ),
						'plugins' => __( 'Plugins', 'trakaksin-release-tracker' ),
						'themes'  => __( 'Themes', 'trakaksin-release-tracker' ),
					) as $type => $label ) :
						$subset = 'all' === $type ? $items : array_filter(
							$items,
							static function ( $item ) use ( $type ) {
								return ( $item['type'] ?? 'plugins' ) === $type;
							}
						);
						?>
					<button type="button" data-trakaksin-type="<?php echo esc_attr( $type ); ?>" aria-pressed="<?php echo 'all' === $type ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
					<template data-trakaksin-summary="<?php echo esc_attr( $type ); ?>"><?php echo self::summary( $subset ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by summary. ?></template>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<div class="trakaksin-actions" hidden>
				<?php foreach ( (array) $actions as $action => $label ) : ?>
					<button type="button" data-trakaksin-action="<?php echo esc_attr( sanitize_key( $action ) ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</div>
			<h2 class="trakaksin-table-title" data-all="<?php esc_attr_e( 'All items', 'trakaksin-release-tracker' ); ?>" data-plugins="<?php esc_attr_e( 'Plugins', 'trakaksin-release-tracker' ); ?>" data-themes="<?php esc_attr_e( 'Themes', 'trakaksin-release-tracker' ); ?>" hidden><?php echo esc_html( 'themes' === ( $options['type'] ?? '' ) ? __( 'Themes', 'trakaksin-release-tracker' ) : ( 'plugins' === ( $options['type'] ?? '' ) ? __( 'Plugins', 'trakaksin-release-tracker' ) : __( 'All items', 'trakaksin-release-tracker' ) ) ); ?></h2>
			<div class="trakaksin-scroll" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Developer portfolio table', 'trakaksin-release-tracker' ); ?>">
			<table class="trakaksin-table">
				<caption><?php esc_html_e( 'Developer portfolio', 'trakaksin-release-tracker' ); ?></caption>
				<thead><tr>
					<th scope="col" class="all trakaksin-sl" data-dt-order="disable" data-priority="1"><?php esc_html_e( 'SL', 'trakaksin-release-tracker' ); ?></th>
				<?php foreach ( $options['columns'] as $column ) : ?>
					<th scope="col" class="<?php echo 'name' === $column ? 'all trakaksin-item' : 'trakaksin-metric'; ?>" data-priority="<?php echo esc_attr( 'name' === $column ? 2 : 10 ); ?>"><?php echo esc_html( $labels[ $column ] ); ?></th>
				<?php endforeach; ?>
				</tr></thead><tbody>
				<?php foreach ( $items as $index => $item ) : ?>
					<tr data-trakaksin-type="<?php echo esc_attr( $item['type'] ?? 'plugins' ); ?>">
						<td class="trakaksin-sl"><?php echo esc_html( $index + 1 ); ?></td>
					<?php foreach ( $options['columns'] as $column ) : ?>
						<td class="<?php echo 'name' === $column ? 'trakaksin-item' : 'trakaksin-metric'; ?>" data-order="<?php echo esc_attr( 'last_updated' === $column ? ( $item['updated_timestamp'] ?? 0 ) : ( $item[ $column ] ?? '' ) ); ?>" data-export="<?php echo esc_attr( self::cell( $item, $column, $options['date_format'] ) ); ?>"<?php echo 'name' === $column ? ' data-search="' . esc_attr( self::cell( $item, $column, $options['date_format'] ) . ' ' . ( $item['slug'] ?? '' ) ) . '"' : ''; ?>>
							<?php echo self::cell_html( $item, $column, $options, $current ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value escaped by cell_html. ?>
						</td>
					<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<?php endif; ?>
			<p class="trakaksin-meta trakaksin-footnote"><?php esc_html_e( 'Last updated is directory metadata, not a verified version release date. Installs are approximate. Support counts cover the directory’s reporting window. Summary totals use available values; average rating is the unweighted mean of rated items. Plugin-only fields unavailable for themes appear as —.', 'trakaksin-release-tracker' ); ?></p>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Summary cards from available values, before table filtering/paging.
	 *
	 * @param array $items Records.
	 * @return string Escaped markup.
	 */
	public static function summary( array $items ) {
		$installs  = array_filter( array_column( $items, 'active_installs' ), 'is_numeric' );
		$downloads = array_filter( array_column( $items, 'downloaded' ), 'is_numeric' );
		$support   = array_filter( array_column( $items, 'support' ), 'is_numeric' );
		$types     = array_unique(
			array_map(
				static function ( $item ) {
					return 'themes' === ( $item['type'] ?? '' ) ? 'themes' : 'plugins';
				},
				$items
			)
		);
		$published = array( 'themes' ) === array_values( $types ) ? __( 'Published themes', 'trakaksin-release-tracker' ) : ( array( 'plugins' ) === array_values( $types ) || ! $types ? __( 'Published plugins', 'trakaksin-release-tracker' ) : __( 'Published plugins and themes', 'trakaksin-release-tracker' ) );
		$cards     = array(
			array( _n( 'Total item', 'Total items', count( $items ), 'trakaksin-release-tracker' ), number_format_i18n( count( $items ) ), $published ),
			array( _n( 'Active install', 'Active installs', array_sum( $installs ), 'trakaksin-release-tracker' ), $installs ? number_format_i18n( array_sum( $installs ) ) : '—', __( 'Approximate, from the directory', 'trakaksin-release-tracker' ) ),
			array( _n( 'Total download', 'Total downloads', array_sum( $downloads ), 'trakaksin-release-tracker' ), $downloads ? number_format_i18n( array_sum( $downloads ) ) : '—', __( 'All items combined', 'trakaksin-release-tracker' ) ),
			array( _n( 'Open support thread', 'Open support threads', array_sum( $support ), 'trakaksin-release-tracker' ), $support ? number_format_i18n( array_sum( $support ) ) : '—', __( 'Within the reporting window', 'trakaksin-release-tracker' ) ),
		);
		$ratings   = array_filter(
			$items,
			static function ( $item ) {
				return is_numeric( $item['rating'] ?? null ) && ( $item['num_ratings'] ?? 0 ) > 0;
			}
		);
		$cards[]   = array( __( 'Average rating', 'trakaksin-release-tracker' ), $ratings ? number_format_i18n( array_sum( array_column( $ratings, 'rating' ) ) / count( $ratings ), 2 ) . ' / 5' : '—', __( 'Unweighted mean of rated items', 'trakaksin-release-tracker' ) );
		$oldest    = null;
		foreach ( $items as $item ) {
			if ( null !== $item['age'] && ( null === $oldest || $item['age'] > $oldest['age'] ) ) {
				$oldest = $item;
			}
		}
		/* translators: %s: days since the item was last updated. */
		$cards[] = array( __( 'Longest since update', 'trakaksin-release-tracker' ), $oldest ? $oldest['name'] : '—', $oldest ? sprintf( _n( '%s day', '%s days', $oldest['age'], 'trakaksin-release-tracker' ), number_format_i18n( $oldest['age'] ) ) : '' );
		$html    = '<dl class="trakaksin-summary">';
		foreach ( $cards as $card ) {
			$html .= '<div class="trakaksin-stat"><dt>' . esc_html( $card[0] ) . '</dt><dd>' . esc_html( $card[1] ) . '</dd>' . ( '' !== $card[2] ? '<dd class="trakaksin-stat-note">' . esc_html( $card[2] ) . '</dd>' : '' ) . '</div>';
		}
		return $html . '</dl>';
	}

	/**
	 * Attention panel, sharing badge thresholds with the table.
	 *
	 * @param array  $items Records.
	 * @param array  $options Settings.
	 * @param string $current Current WordPress version.
	 * @return string Escaped markup.
	 */
	public static function attention( array $items, array $options, $current ) {
		$entries = array();
		foreach ( $items as $item ) {
			$reasons  = array();
			$stale    = null !== $item['age'] && $item['age'] >= $options['gap_red'];
			$outdated = Repository::outdated( $item['tested'] ?? '', $current );
			$support  = 'themes' !== ( $item['type'] ?? 'plugins' ) && self::from_directory( $item ) ? ( $item['support'] ?? 0 ) : 0;
			if ( $support > 0 ) {
				$reasons[] = '<a class="trakaksin-badge trakaksin-red" href="' . esc_url( self::support_url( $item ) ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: unresolved thread count. */ _n( '%s open support thread', '%s open support threads', $support, 'trakaksin-release-tracker' ), number_format_i18n( $support ) ) ) . '">' . esc_html( sprintf( /* translators: %s: unresolved thread count. */ _n( 'Open support: %s', 'Open support: %s', $support, 'trakaksin-release-tracker' ), number_format_i18n( $support ) ) ) . '</a>';
			}
			if ( $stale ) {
				$reasons[] = '<span class="trakaksin-badge trakaksin-red">' . esc_html( sprintf( /* translators: %s: elapsed days. */ _n( 'Not updated in %s day', 'Not updated in %s days', $item['age'], 'trakaksin-release-tracker' ), number_format_i18n( $item['age'] ) ) ) . '</span>';
			}
			if ( $outdated ) {
				$reasons[] = '<span class="trakaksin-badge trakaksin-amber">' . esc_html( sprintf( /* translators: 1: tested WordPress version, 2: current WordPress version. */ __( 'Tested up to %1$s < WP %2$s', 'trakaksin-release-tracker' ), $item['tested'], $current ) ) . '</span>';
			}
			if ( $reasons ) {
				$entries[] = array(
					'name'     => $item['name'],
					// Red issues precede compatibility-only warnings; ties use reason count, support and age.
					'severity' => array( (int) ( $support > 0 || $stale ), count( $reasons ), $support, $item['age'] ?? 0 ),
					'html'     => '<li><strong>' . esc_html( $item['name'] ) . '</strong><div class="trakaksin-reasons">' . implode( '', $reasons ) . '</div></li>',
				);
			}
		}
		usort(
			$entries,
			static function ( $a, $b ) {
				$comparison = $b['severity'] <=> $a['severity'];
				return 0 === $comparison ? strnatcasecmp( $a['name'], $b['name'] ) : $comparison;
			}
		);
		$html = '<section class="trakaksin-attention"><h2>' . esc_html__( 'Needs attention', 'trakaksin-release-tracker' ) . '</h2>';
		if ( ! $entries ) {
			return $html . '<p>' . esc_html__( 'Nothing needs attention in the available data.', 'trakaksin-release-tracker' ) . '</p></section>';
		}
		$html .= '<ul>' . implode( '', array_column( array_slice( $entries, 0, 10 ), 'html' ) ) . '</ul>';
		if ( count( $entries ) > 10 ) {
			$id    = wp_unique_id( 'trakaksin-attention-more-' );
			$html .= '<ul id="' . esc_attr( $id ) . '" class="trakaksin-attention-more">' . implode( '', array_column( array_slice( $entries, 10 ), 'html' ) ) . '</ul>';
			$html .= '<button type="button" class="trakaksin-attention-toggle" aria-controls="' . esc_attr( $id ) . '" aria-expanded="true" hidden>' . esc_html__( 'Show all', 'trakaksin-release-tracker' ) . '</button>';
		}
		return $html . '</section>';
	}

	/**
	 * Directory support URL.
	 *
	 * @param array $item Record.
	 * @return string
	 */
	private static function support_url( array $item ) {
		return 'https://wordpress.org/support/plugin/' . rawurlencode( $item['slug'] ) . '/';
	}

	/**
	 * Whether a record comes from the WordPress.org directory. Records added through
	 * filters with another `source` get no WordPress.org link or support count.
	 *
	 * @param array $item Record.
	 * @return bool
	 */
	private static function from_directory( array $item ) {
		return ! isset( $item['source'] ) || 'wordpress.org' === $item['source'];
	}

	/**
	 * Readable age with at most two units: "4 months 10 days ago", "1 year 2 months ago", "Today".
	 *
	 * @param int $days Days since the last update.
	 * @return string
	 */
	public static function days_ago( $days ) {
		$days = max( 0, (int) $days );
		if ( 0 === $days ) {
			return __( 'Today', 'trakaksin-release-tracker' );
		}
		$years  = intdiv( $days, 365 );
		$months = intdiv( $days % 365, 30 );
		$rest   = ( $days % 365 ) % 30;
		$parts  = array();
		if ( $years ) {
			/* translators: %s: number of years. */
			$parts[] = sprintf( _n( '%s year', '%s years', $years, 'trakaksin-release-tracker' ), number_format_i18n( $years ) );
		}
		if ( $months ) {
			/* translators: %s: number of months. */
			$parts[] = sprintf( _n( '%s month', '%s months', $months, 'trakaksin-release-tracker' ), number_format_i18n( $months ) );
		}
		if ( $rest && ! $years ) {
			/* translators: %s: number of days. */
			$parts[] = sprintf( _n( '%s day', '%s days', $rest, 'trakaksin-release-tracker' ), number_format_i18n( $rest ) );
		}
		/* translators: %s: a duration such as "4 months 10 days". */
		return sprintf( __( '%s ago', 'trakaksin-release-tracker' ), implode( ' ', $parts ) );
	}

	/**
	 * Safe rich cell markup.
	 *
	 * @param array  $item Record.
	 * @param string $column Column.
	 * @param array  $options Settings.
	 * @param string $current Current WordPress version.
	 * @return string Escaped markup.
	 */
	private static function cell_html( array $item, $column, array $options, $current ) {
		$text  = esc_html( self::cell( $item, $column, $options['date_format'] ) );
		$value = $item[ $column ] ?? null;
		if ( 'name' === $column ) {
			$type  = 'themes' === ( $item['type'] ?? '' ) ? 'themes' : 'plugins';
			$name  = self::cell( $item, $column, $options['date_format'] );
			$split = preg_split( '/\s+[–—-]\s+/u', $name, 2 );
			$title = '<span class="trakaksin-item-name">' . esc_html( $split[0] ) . '</span>';
			if ( $options['links'] && self::from_directory( $item ) ) {
				$title = '<a class="trakaksin-item-name" href="' . esc_url( 'https://wordpress.org/' . $type . '/' . rawurlencode( $item['slug'] ) . '/' ) . '">' . esc_html( $split[0] ) . '</a>';
			}
			$sub   = isset( $split[1] ) ? '<span class="trakaksin-item-sub">' . esc_html( $split[1] ) . '</span>' : '';
			$label = 'themes' === $type ? __( 'Theme', 'trakaksin-release-tracker' ) : __( 'Plugin', 'trakaksin-release-tracker' );
			return $title . $sub . '<small class="trakaksin-item-type">' . esc_html( $item['source'] ?? $label ) . '</small>';
		}
		if ( null === $value || '' === $value ) {
			return $text;
		}
		if ( 'age' === $column ) {
			$tone = $value < $options['gap_green'] ? 'green' : ( $value < $options['gap_red'] ? 'amber' : 'red' );
			return '<span class="trakaksin-gap trakaksin-' . esc_attr( $tone ) . '">' . esc_html( self::days_ago( (int) $value ) ) . '</span>';
		}
		if ( 'tested' === $column && Repository::outdated( $value, $current ) ) {
			return '<span class="trakaksin-badge trakaksin-amber">' . $text . ' <span aria-label="' . esc_attr__( 'Older than current WordPress', 'trakaksin-release-tracker' ) . '">⚠</span></span>';
		}
		if ( 'support' === $column && self::from_directory( $item ) && 'themes' !== ( $item['type'] ?? '' ) ) {
			$tone = $value > 0 ? 'red' : 'green';
			if ( $options['links'] ) {
				return '<a class="trakaksin-badge trakaksin-' . $tone . '" href="' . esc_url( self::support_url( $item ) ) . '">' . $text . '</a>';
			}
			return '<span class="trakaksin-badge trakaksin-' . $tone . '">' . $text . '</span>';
		}
		if ( 'rating' === $column ) {
			$fill = max( 0, min( 100, (float) $value * 20 ) );
			return '<span class="trakaksin-rating"><span class="trakaksin-stars" style="--trakaksin-fill:' . esc_attr( round( $fill, 1 ) ) . '%" aria-hidden="true"></span><span class="trakaksin-rating-value">' . $text . '</span></span>';
		}
		return $text;
	}

	/**
	 * Plain text cells, also suitable for exports.
	 *
	 * @param array  $item Record.
	 * @param string $column Column.
	 * @param string $format Date format.
	 * @return string
	 */
	public static function cell( array $item, $column, $format ) {
		if ( 'themes' === ( $item['type'] ?? '' ) && in_array( $column, array( 'added', 'tested', 'support' ), true ) ) {
			return '—';
		}
		$value = $item[ $column ] ?? null;
		if ( null === $value || '' === $value ) {
			return __( 'Unknown', 'trakaksin-release-tracker' );
		}
		if ( in_array( $column, array( 'added', 'last_updated' ), true ) ) {
			$timestamp = Repository::timestamp( $value );
			return $timestamp ? wp_date( $format, $timestamp ) : __( 'Unknown', 'trakaksin-release-tracker' );
		}
		if ( 'rating' === $column ) {
			return number_format_i18n( $value, 2 );
		}
		return is_int( $value ) ? number_format_i18n( $value ) : (string) $value;
	}

	/**
	 * Bounded arithmetic for additional five-star reviews.
	 *
	 * @param array $ratings Counts indexed 1 through 5.
	 * @param float $target Desired exact average.
	 * @return int|\WP_Error
	 */
	public static function reviews_needed( array $ratings, $target ) {
		if ( ! is_numeric( $target ) || ! is_finite( (float) $target ) || $target < 1 || $target >= 5 ) {
			return new \WP_Error( 'trakaksin_target', __( 'Choose a target of at least 1 and less than 5.', 'trakaksin-release-tracker' ) );
		}
		$total = 0;
		$sum   = 0;
		foreach ( range( 1, 5 ) as $star ) {
			$count  = absint( $ratings[ $star ] ?? 0 );
			$total += $count;
			$sum   += $star * $count;
		}
		return 0 === $total ? 1 : max( 0, (int) ceil( ( $target * $total - $sum ) / ( 5 - $target ) ) );
	}

	/**
	 * Review estimator using portfolio API data, never arbitrary URL fetching.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function reviews( $atts ) {
		$atts = shortcode_atts(
			array(
				'author' => Settings::get()['author'],
				'slug'   => '',
				'url'    => '',
				'target' => '4.8',
			),
			$atts
		);
		if ( $atts['url'] ) {
			$url = wp_parse_url( $atts['url'] );
			if ( ! $url || 'https' !== ( $url['scheme'] ?? '' ) || 'wordpress.org' !== ( $url['host'] ?? '' ) || isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['port'] ) || ! preg_match( '#^/support/plugin/([a-z0-9-]+)/reviews/?$#', $url['path'] ?? '', $matches ) ) {
				return '<p>' . esc_html__( 'Enter a valid WordPress.org plugin reviews URL.', 'trakaksin-release-tracker' ) . '</p>';
			}
			$atts['slug'] = $matches[1];
		}
		$check = self::reviews_needed( array(), $atts['target'] );
		if ( is_wp_error( $check ) ) {
			return '<p>' . esc_html( $check->get_error_message() ) . '</p>';
		}
		$data = ( new Repository() )->portfolio( $atts['author'] );
		if ( is_wp_error( $data ) ) {
			return '<p>' . esc_html( $data->get_error_message() ) . '</p>';
		}
		foreach ( $data['items'] as $item ) {
			if ( $item['slug'] === $atts['slug'] ) {
				if ( array_sum( $item['ratings'] ) !== $item['num_ratings'] ) {
					break;
				}
				wp_enqueue_style( 'trakaksin-portfolio' );
				$needed = self::reviews_needed( $item['ratings'], $atts['target'] );
				return '<div class="trakaksin-portfolio"><div class="trakaksin-review-card"><h3>' . esc_html__( 'Review target calculator', 'trakaksin-release-tracker' ) . '</h3><p>' . esc_html( sprintf( /* translators: 1: plugin name, 2: review count, 3: target average. */ _n( '%1$s: an estimated %2$s additional five-star review to reach %3$s. This is a mathematical estimate, not a guarantee.', '%1$s: an estimated %2$s additional five-star reviews to reach %3$s. This is a mathematical estimate, not a guarantee.', $needed, 'trakaksin-release-tracker' ), $item['name'], number_format_i18n( $needed ), number_format_i18n( (float) $atts['target'], 2 ) ) ) . '</p></div></div>';
			}
		}
		return '<p>' . esc_html__( 'Rating distribution is unavailable for this plugin and author.', 'trakaksin-release-tracker' ) . '</p>';
	}
}
