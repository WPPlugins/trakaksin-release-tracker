<?php
/**
 * Settings API and portfolio dashboard.
 *
 * @package Trakaksin
 */

namespace Trakaksin;

defined( 'ABSPATH' ) || exit;

/** Administrative interface. */
final class Admin {
	/**
	 * Settings group and page slug shared by every Settings API call.
	 */
	const SETTINGS_PAGE = 'trakaksin';

	/**
	 * Attach hooks.
	 *
	 * @return void
	 */
	public function boot() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'settings' ) );
		add_action( 'admin_post_trakaksin_clear_cache', array( $this, 'clear' ) );
		add_action( 'update_option_trakaksin_settings', array( $this, 'changed' ), 10, 2 );
	}

	/**
	 * Settings screen registration.
	 *
	 * @return void
	 */
	public function menu() {
		add_menu_page( __( 'Trakaksin', 'trakaksin-release-tracker' ), __( 'Trakaksin', 'trakaksin-release-tracker' ), 'manage_options', 'trakaksin', array( $this, 'overview' ), 'dashicons-chart-bar' );
		add_submenu_page( 'trakaksin', __( 'Portfolio Overview', 'trakaksin-release-tracker' ), __( 'Overview', 'trakaksin-release-tracker' ), 'manage_options', 'trakaksin', array( $this, 'overview' ) );
		add_submenu_page( 'trakaksin', __( 'Settings', 'trakaksin-release-tracker' ), __( 'Settings', 'trakaksin-release-tracker' ), 'manage_options', 'trakaksin-settings', array( $this, 'page' ) );
	}

	/**
	 * Register Settings API fields.
	 *
	 * @return void
	 */
	public function settings() {
		register_setting(
			self::SETTINGS_PAGE,
			'trakaksin_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Trakaksin\\Settings', 'sanitize' ),
				'default'           => Settings::defaults(),
			)
		);
		add_settings_section( 'trakaksin_main', __( 'Portfolio defaults', 'trakaksin-release-tracker' ), '__return_false', self::SETTINGS_PAGE );
		$fields = array(
			'author'      => __( 'WordPress.org author username', 'trakaksin-release-tracker' ),
			'type'        => __( 'Default portfolio type', 'trakaksin-release-tracker' ),
			'gap_green'   => __( 'Green release gap: fewer than this many days', 'trakaksin-release-tracker' ),
			'gap_red'     => __( 'Red release gap: this many days or more', 'trakaksin-release-tracker' ),
			'consent'     => __( 'Enable WordPress.org API requests', 'trakaksin-release-tracker' ),
			'cache_hours' => __( 'Cache duration (hours, 1–168)', 'trakaksin-release-tracker' ),
			'date_format' => __( 'PHP date format', 'trakaksin-release-tracker' ),
			'columns'     => __( 'Visible columns', 'trakaksin-release-tracker' ),
			'sort'        => __( 'Default sort column', 'trakaksin-release-tracker' ),
			'order'       => __( 'Sort order', 'trakaksin-release-tracker' ),
			'search'      => __( 'Enable search', 'trakaksin-release-tracker' ),
			'links'       => __( 'Link item names to WordPress.org', 'trakaksin-release-tracker' ),
			'page_size'   => __( 'Rows per page (5–100)', 'trakaksin-release-tracker' ),
			'delete_data' => __( 'Delete settings on uninstall', 'trakaksin-release-tracker' ),
		);
		foreach ( $fields as $key => $label ) {
			add_settings_field(
				$key,
				$label,
				array( $this, 'field' ),
				self::SETTINGS_PAGE,
				'trakaksin_main',
				array(
					'label_for' => 'trakaksin-' . $key,
					'key'       => $key,
				)
			);
		}
	}

	/**
	 * One settings field.
	 *
	 * @param array $args Field arguments.
	 * @return void
	 */
	public function field( $args ) {
		$key   = $args['key'];
		$value = Settings::get()[ $key ];
		$name  = 'trakaksin_settings[' . $key . ']';
		$id    = 'trakaksin-' . $key;
		if ( 'columns' === $key ) {
			foreach ( Settings::columns() as $column => $label ) {
				printf( '<label><input type="checkbox" name="%1$s[]" value="%2$s" %3$s /> %4$s</label><br>', esc_attr( $name ), esc_attr( $column ), checked( in_array( $column, $value, true ), true, false ), esc_html( $label ) );
			}
		} elseif ( in_array( $key, array( 'sort', 'order', 'type' ), true ) ) {
			$choices = 'sort' === $key ? Settings::columns() : array(
				'asc'  => __( 'Ascending', 'trakaksin-release-tracker' ),
				'desc' => __( 'Descending', 'trakaksin-release-tracker' ),
			);
			if ( 'type' === $key ) {
				$choices = array(
					'plugins' => __( 'Plugins', 'trakaksin-release-tracker' ),
					'themes'  => __( 'Themes', 'trakaksin-release-tracker' ),
					'all'     => __( 'Plugins and themes', 'trakaksin-release-tracker' ),
				);
			}
			printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
			foreach ( $choices as $choice => $label ) {
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $choice ), selected( $value, $choice, false ), esc_html( $label ) );
			}
			echo '</select>';
		} elseif ( in_array( $key, array( 'consent', 'search', 'links', 'delete_data' ), true ) ) {
			printf( '<input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s />', esc_attr( $id ), esc_attr( $name ), checked( $value, 1, false ) );
		} else {
			printf( '<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="regular-text" />', in_array( $key, array( 'cache_hours', 'page_size', 'gap_green', 'gap_red' ), true ) ? 'number' : 'text', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
		}
		if ( 'consent' === $key ) {
			echo '<p class="description">' . esc_html__( 'Allows server requests to api.wordpress.org when a portfolio is displayed. Sends the requested author and your server IP; no visitor tracking. Disable to stop requests. See readme.txt for service terms and privacy links.', 'trakaksin-release-tracker' ) . '</p>';
		}
	}

	/**
	 * Invalidate changed configuration.
	 *
	 * @param array $old Previous settings.
	 * @param array $updated New settings.
	 * @return void
	 */
	public function changed( $old, $updated ) {
		Repository::clear( $old['author'] ?? '' );
		Repository::clear( $updated['author'] ?? '' );
	}

	/**
	 * Authorized cache maintenance.
	 *
	 * @return void
	 */
	public function clear() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot manage this portfolio.', 'trakaksin-release-tracker' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'trakaksin_clear_cache' );
		$author = isset( $_POST['author'] ) && is_string( $_POST['author'] ) ? sanitize_user( wp_unslash( $_POST['author'] ), true ) : Settings::get()['author'];
		Repository::clear( $author );
		delete_transient( 'trakaksin_core_version' );
		( new Repository() )->portfolio( $author, 'all' );
		/**
		 * Fires after an authorized manual cache clear.
		 *
		 * @param string $author Author cleared.
		 */
		do_action( 'trakaksin_cache_cleared', $author );
		wp_safe_redirect( admin_url( 'admin.php?page=trakaksin' ) );
		exit;
	}

	/**
	 * Configured author's combined portfolio, with administrator maintenance.
	 *
	 * @return void
	 */
	public function overview() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options                = Settings::sanitize( Settings::get() );
		$options['type']        = 'all';
		$options['attention']   = true;
		$options['type_filter'] = true;
		$options['links']       = 1;
		$options['columns']     = array_values( array_unique( array_merge( array( 'name' ), $options['columns'] ) ) );
		?>
		<div class="wrap trakaksin-portfolio trakaksin-admin">
			<div class="trakaksin-admin-heading"><div><p class="trakaksin-eyebrow">TRAKAKSIN</p><h1><?php esc_html_e( 'Portfolio Overview', 'trakaksin-release-tracker' ); ?></h1>
			<p><?php echo esc_html( $options['author'] ? '@' . $options['author'] : __( 'Your WordPress.org plugins and themes, in one place.', 'trakaksin-release-tracker' ) ); ?></p></div>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="trakaksin_clear_cache" />
				<?php wp_nonce_field( 'trakaksin_clear_cache' ); ?>
				<button type="submit"><?php esc_html_e( 'Refresh data', 'trakaksin-release-tracker' ); ?></button>
			</form></div>
			<?php
			if ( '' === $options['author'] ) {
				echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=trakaksin-settings' ) ) . '">' . esc_html__( 'Choose your author in Settings to get started.', 'trakaksin-release-tracker' ) . '</a></p>';
			} else {
				$data = ( new Repository() )->portfolio( $options['author'], 'all' );
				if ( is_wp_error( $data ) ) {
					echo '<p role="status">' . esc_html( $data->get_error_message() ) . '</p>';
				} else {
					echo ( new Renderer() )->table( $data, $options ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes every value.
				}
			}
			?>
		</div>
		<?php
	}

	/**
	 * Render dashboard and configuration.
	 *
	 * @return void
	 */
	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap trakaksin-portfolio trakaksin-admin">
			<h1><?php esc_html_e( 'Portfolio settings', 'trakaksin-release-tracker' ); ?></h1>
			<?php settings_errors(); ?>
			<form action="options.php" method="post">
				<?php settings_fields( self::SETTINGS_PAGE ); ?>
				<?php do_settings_sections( self::SETTINGS_PAGE ); ?>
				<?php submit_button(); ?>
			</form>
			<h2><?php esc_html_e( 'Cache maintenance', 'trakaksin-release-tracker' ); ?></h2>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="trakaksin_clear_cache" />
				<?php wp_nonce_field( 'trakaksin_clear_cache' ); ?>
				<label for="trakaksin-clear-author"><?php esc_html_e( 'Author to clear', 'trakaksin-release-tracker' ); ?></label>
				<input id="trakaksin-clear-author" name="author" value="<?php echo esc_attr( Settings::get()['author'] ); ?>" />
				<?php submit_button( __( 'Clear cache', 'trakaksin-release-tracker' ), 'secondary' ); ?>
			</form>
			<h2><?php esc_html_e( 'Display your portfolio', 'trakaksin-release-tracker' ); ?></h2>
			<p><?php esc_html_e( 'Insert the Developer Portfolio block or use this shortcode. Each table displays one author; attributes can override the display defaults.', 'trakaksin-release-tracker' ); ?></p>
			<code>[trakaksin author="wordpressdotorg" columns="name,version,last_updated,rating" sort="last_updated" order="desc"]</code>

			<?php
			/** Fires after the portfolio settings page; extensions own their markup. */
			do_action( 'trakaksin_admin_after_portfolio' );
			?>
		</div>
		<?php
	}
}
