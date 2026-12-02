<?php
/**
 * Admin settings for SosWoo Title Limit.
 *
 * @package SosWoo_Title_Limit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin settings class.
 */
class SosWoo_TL_Admin {

	/**
	 * Set up admin hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Add the plugin settings page.
	 */
	public function add_admin_menu() {
		add_menu_page(
			esc_html__( 'SosWoo Title Limit', 'soswoo-title-limit-for-woocommerce' ),
			esc_html__( 'SosWoo Title Limit', 'soswoo-title-limit-for-woocommerce' ),
			'manage_options',
			'soswoo-title-limit-for-woocommerce',
			array( $this, 'settings_page_html' ),
			'dashicons-text',
			56
		);
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		register_setting(
			'soswoo_tl_options_group',
			'soswoo_tl_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize submitted settings while preserving values from other tabs.
	 *
	 * @param mixed $input Submitted settings.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$existing_options = get_option( 'soswoo_tl_settings', array() );
		if ( ! is_array( $existing_options ) ) {
			$existing_options = array();
		}

		if ( ! is_array( $input ) ) {
			return $existing_options;
		}

		// WordPress unslashes option values before invoking the registered sanitization callback.

		$allowed_tabs = array( 'general', 'shop', 'product', 'category', 'home', 'tag' );
		$active_tab   = isset( $input['active_tab'] ) ? sanitize_key( $input['active_tab'] ) : 'general';

		if ( ! in_array( $active_tab, $allowed_tabs, true ) ) {
			$active_tab = 'general';
		}

		// The active tab is a form-control value, not a saved plugin setting.
		unset( $input['active_tab'] );

		$sanitized = $existing_options;

		if ( 'general' === $active_tab ) {
			$sanitized['general_word_boundary'] = isset( $input['general_word_boundary'] ) ? 1 : 0;
		} else {
			$sanitized[ $active_tab . '_limit' ]    = isset( $input[ $active_tab . '_limit' ] ) ? absint( $input[ $active_tab . '_limit' ] ) : 0;
			$sanitized[ $active_tab . '_ellipsis' ] = isset( $input[ $active_tab . '_ellipsis' ] ) ? 1 : 0;
		}

		return $sanitized;
	}

	/**
	 * Render the plugin settings page.
	 */
	public function settings_page_html() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$allowed_tabs = array( 'general', 'shop', 'product', 'category', 'home', 'tag' );

		// Tab navigation is read-only, but verify its nonce to protect the request
		// and satisfy WordPress security checks for processed query parameters.
		if ( isset( $_GET['tab'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified immediately below.
			check_admin_referer( 'soswoo_tl_tab' );
			$requested_tab = sanitize_key( wp_unslash( $_GET['tab'] ) );
		} else {
			$requested_tab = 'general';
		}

		$active_tab = in_array( $requested_tab, $allowed_tabs, true ) ? $requested_tab : 'general';

		$options = get_option( 'soswoo_tl_settings', array() );
		if ( ! is_array( $options ) ) {
			$options = array();
		}

		$word_boundary = isset( $options['general_word_boundary'] ) ? absint( $options['general_word_boundary'] ) : 0;

		$tabs = array(
			'general'  => __( 'General', 'soswoo-title-limit-for-woocommerce' ),
			'shop'     => __( 'Shop Page', 'soswoo-title-limit-for-woocommerce' ),
			'product'  => __( 'Product Page', 'soswoo-title-limit-for-woocommerce' ),
			'category' => __( 'Category Page', 'soswoo-title-limit-for-woocommerce' ),
			'home'     => __( 'Home Page', 'soswoo-title-limit-for-woocommerce' ),
			'tag'      => __( 'Tag Page', 'soswoo-title-limit-for-woocommerce' ),
		);
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<?php settings_errors(); ?>

			<h2 class="nav-tab-wrapper">
				<?php foreach ( $tabs as $tab_key => $tab_label ) : ?>
					<?php
					$tab_url = add_query_arg(
						array(
							'page' => 'soswoo-title-limit-for-woocommerce',
							'tab'  => $tab_key,
						),
						admin_url( 'admin.php' )
					);
					$tab_url = wp_nonce_url( $tab_url, 'soswoo_tl_tab' );
					?>
					<a href="<?php echo esc_url( $tab_url ); ?>" class="nav-tab <?php echo ( $active_tab === $tab_key ) ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $tab_label ); ?>
					</a>
				<?php endforeach; ?>
			</h2>

			<form method="post" action="options.php">
				<?php settings_fields( 'soswoo_tl_options_group' ); ?>
				<input type="hidden" name="soswoo_tl_settings[active_tab]" value="<?php echo esc_attr( $active_tab ); ?>">

				<?php if ( 'general' === $active_tab ) : ?>
					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Shorten at End of Word', 'soswoo-title-limit-for-woocommerce' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="soswoo_tl_settings[general_word_boundary]" value="1" <?php checked( 1, $word_boundary ); ?> />
									<?php esc_html_e( 'Limit title length at the end of the current word instead of breaking mid-word. Affects all active page limits.', 'soswoo-title-limit-for-woocommerce' ); ?>
								</label>
							</td>
						</tr>
					</table>
				<?php else : ?>
					<?php
					$limit    = isset( $options[ $active_tab . '_limit' ] ) ? absint( $options[ $active_tab . '_limit' ] ) : 0;
					$ellipsis = isset( $options[ $active_tab . '_ellipsis' ] ) ? absint( $options[ $active_tab . '_ellipsis' ] ) : 0;
					?>
					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Product Title Length', 'soswoo-title-limit-for-woocommerce' ); ?></th>
							<td>
								<input type="number" name="soswoo_tl_settings[<?php echo esc_attr( $active_tab ); ?>_limit]" value="<?php echo esc_attr( $limit ); ?>" min="0" step="1" class="small-text" />
								<p class="description"><?php esc_html_e( 'Set the limit for the product titles (maximum number of characters). Set 0 to disable.', 'soswoo-title-limit-for-woocommerce' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Add "..." to the end', 'soswoo-title-limit-for-woocommerce' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="soswoo_tl_settings[<?php echo esc_attr( $active_tab ); ?>_ellipsis]" value="1" <?php checked( 1, $ellipsis ); ?> />
									<?php esc_html_e( 'Add "..." if product titles are longer than the character limit.', 'soswoo-title-limit-for-woocommerce' ); ?>
								</label>
							</td>
						</tr>
					</table>
				<?php endif; ?>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}

new SosWoo_TL_Admin();
