<?php
/**
 * Plugin Name: SosWoo Title Limit for WooCommerce
 * Plugin URI: https://soswoo.com/woocommerce-plugin/product-title-limit-for-woocommerce/
 * Description: Limits WooCommerce product titles globally and per page (Shop, Category, Product, Home, Tag) with word-boundary safety and ellipsis support.
 * Version: 1.0.2
 * Author: Suresh Dindorkar
 * Text Domain: soswoo-title-limit-for-woocommerce
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 10.9.3
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define plugin constants.
define( 'SOSWOO_TL_VERSION', '1.0.2' );
define( 'SOSWOO_TL_PATH', plugin_dir_path( __FILE__ ) );
define( 'SOSWOO_TL_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main plugin class.
 */
class SosWoo_Title_Limit {

	/**
	 * Plugin instance.
	 *
	 * @var SosWoo_Title_Limit|null
	 */
	private static $instance = null;

	/**
	 * Get the plugin instance.
	 *
	 * @return SosWoo_Title_Limit
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Set up the plugin.
	 */
	private function __construct() {
		// Include admin settings only in the administration area.
		if ( is_admin() ) {
			require_once SOSWOO_TL_PATH . 'admin-settings.php';
		}

		// Hook title truncation filters.
		add_filter( 'the_title', array( $this, 'filter_product_title' ), 10, 2 );
	}

	/**
	 * Determine the current page context.
	 *
	 * @return string
	 */
	private function get_current_context() {
		if ( is_admin() || ! class_exists( 'WooCommerce' ) ) {
			return '';
		}

		// Check WooCommerce contexts before the homepage because the Shop page
		// may also be configured as the site's front page.
		if ( function_exists( 'is_product' ) && is_product() ) {
			return 'product';
		}

		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return 'shop';
		}

		if ( function_exists( 'is_product_category' ) && is_product_category() ) {
			return 'category';
		}

		if ( function_exists( 'is_product_tag' ) && is_product_tag() ) {
			return 'tag';
		}

		if ( is_front_page() || is_home() ) {
			return 'home';
		}

		return '';
	}

	/**
	 * Filter product titles according to the configured page context.
	 *
	 * @param string $title   Product title.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	public function filter_product_title( $title, $post_id = 0 ) {
		// Do not alter titles outside eligible front-end product title contexts.
		if ( ! $post_id || 'product' !== get_post_type( $post_id ) ) {
			return $title;
		}

		if ( is_admin() || ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
			return $title;
		}

		$context = $this->get_current_context();
		if ( ! $context ) {
			return $title;
		}

		$options = get_option( 'soswoo_tl_settings', array() );
		if ( ! is_array( $options ) ) {
			$options = array();
		}

		$limit = isset( $options[ $context . '_limit' ] ) ? absint( $options[ $context . '_limit' ] ) : 0;
		if ( $limit <= 0 ) {
			return $title;
		}

		$add_ellipsis  = isset( $options[ $context . '_ellipsis' ] ) && 1 === absint( $options[ $context . '_ellipsis' ] );
		$word_boundary = isset( $options['general_word_boundary'] ) && 1 === absint( $options['general_word_boundary'] );

		$truncated_title = $this->truncate_title_string( $title, $limit, $add_ellipsis, $word_boundary );

		// Escape only the modified title returned for front-end display.
		return esc_html( $truncated_title );
	}

	/**
	 * Get the length of a string, using multibyte support when available.
	 *
	 * @param string $string String to measure.
	 * @return int
	 */
	private function get_string_length( $string ) {
		if ( function_exists( 'mb_strlen' ) ) {
			return mb_strlen( $string, 'UTF-8' );
		}

		$characters = preg_split( '//u', $string, -1, PREG_SPLIT_NO_EMPTY );
		return false !== $characters ? count( $characters ) : strlen( $string );
	}

	/**
	 * Get a substring, using multibyte support when available.
	 *
	 * @param string $string String to process.
	 * @param int    $start  Starting character position.
	 * @param int    $length Number of characters.
	 * @return string
	 */
	private function get_string_substring( $string, $start, $length ) {
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $string, $start, $length, 'UTF-8' );
		}

		$characters = preg_split( '//u', $string, -1, PREG_SPLIT_NO_EMPTY );
		if ( false !== $characters ) {
			return implode( '', array_slice( $characters, $start, $length ) );
		}

		return substr( $string, $start, $length );
	}

	/**
	 * Find the last space in a string, using multibyte support when available.
	 *
	 * @param string $string String to search.
	 * @return int|false
	 */
	private function get_last_space_position( $string ) {
		if ( function_exists( 'mb_strrpos' ) ) {
			return mb_strrpos( $string, ' ', 0, 'UTF-8' );
		}

		return strrpos( $string, ' ' );
	}

	/**
	 * Truncate a string with optional word-boundary and ellipsis support.
	 *
	 * @param string $title         Product title.
	 * @param int    $limit         Maximum number of characters.
	 * @param bool   $add_ellipsis  Whether to append an ellipsis.
	 * @param bool   $word_boundary Whether to stop at the previous word boundary.
	 * @return string
	 */
	private function truncate_title_string( $title, $limit, $add_ellipsis, $word_boundary ) {
		if ( $this->get_string_length( $title ) <= $limit ) {
			return $title;
		}

		$truncated = $this->get_string_substring( $title, 0, $limit );

		if ( $word_boundary ) {
			$last_space = $this->get_last_space_position( $truncated );
			if ( false !== $last_space && $last_space > 0 ) {
				$truncated = $this->get_string_substring( $truncated, 0, $last_space );
			}
		}

		$truncated = trim( $truncated );

		if ( $add_ellipsis ) {
			$truncated .= '...';
		}

		return $truncated;
	}
}

// Declare compatibility with HPOS. This plugin does not read or write order data.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

// Initialize the plugin.
SosWoo_Title_Limit::get_instance();
