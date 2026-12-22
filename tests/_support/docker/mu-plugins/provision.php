<?php
/**
 * Plugin Name: E2E tests Provision manager
 * Description: Switches the cart and checkout mode, and adds the products of the browser tests.
 * Version: 1.0
 * Author: WooCommerce
 * Author URI: https://woocommerce.com/
 *
 * @package WooCommerce Product Dependencies
 */

use Automattic\WooCommerce\ExtensionTooling\Checkout_Mode;

defined( 'ABSPATH' ) || exit;

require_once WP_CONTENT_DIR . '/woo-extension-tooling/checkout-mode.php';

/**
 * Provision manager as a mu-plugin for the browser test site.
 *
 * @version x.x.x
 */
class WC_Docker_Provision_Manager {

	use Checkout_Mode;

	/**
	 * Theme used for legacy (shortcode-based, classic-theme) e2e mode.
	 */
	const THEME_LEGACY = 'storefront';

	/**
	 * Theme used for blocks (block-based, block-theme) e2e mode.
	 */
	const THEME_BLOCKS = 'twentytwentyfive';

	/**
	 * Add hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'set_test_mode' ), -PHP_INT_MAX );
		add_filter( 'woocommerce_get_cart_page_id', array( __CLASS__, 'filter_cart_page_id' ) );
		add_filter( 'woocommerce_get_checkout_page_id', array( __CLASS__, 'filter_checkout_page_id' ) );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::add_hook( 'after_wp_load', array( __CLASS__, 'register_commands' ) );
		}
	}

	/**
	 * Add the command that the shared provision-e2e-store.sh runs.
	 */
	public static function register_commands() {
		WP_CLI::add_command( 'wc docker-e2e provision', array( __CLASS__, 'provision' ) );
	}

	/**
	 * Switch the cart and checkout mode.
	 */
	public static function set_test_mode() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Test site only.
		if ( ! empty( $_GET['set_blocks_test_mode'] ) ) {
			self::switch_test_mode( 'blocks' );
		} elseif ( ! empty( $_GET['set_legacy_test_mode'] ) ) {
			self::switch_test_mode( 'legacy' );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Add the products and store settings of the browser tests.
	 */
	public static function provision() {
		// Customers register on the My account page with only an email address.
		update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
		update_option( 'woocommerce_registration_generate_password', 'yes' );

		$courses = wp_insert_term( 'Courses', 'product_cat' );
		if ( is_wp_error( $courses ) ) {
			WP_CLI::error( $courses->get_error_message() );
		}

		$membership = self::add_product( 'Membership' );
		self::add_product( 'Beginner Course', array(), array( $courses['term_id'] ) );
		self::add_product(
			'Members Event',
			array(
				'_dependency_type' => (string) WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE,
				'_tied_products'   => array( $membership ),
			)
		);
		self::add_product(
			'Alumni Event',
			array(
				'_dependency_type' => (string) WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP,
				'_tied_products'   => array( $membership ),
			)
		);
		self::add_product(
			'Course Workshop',
			array(
				'_dependency_selection_type' => 'category_ids',
				'_dependency_type'           => (string) WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER,
				'_tied_categories'           => array( $courses['term_id'] ),
			)
		);

		WP_CLI::success( 'Provision done.' );
	}

	/**
	 * Add a published, virtual product.
	 *
	 * @param string $name       Product name.
	 * @param array  $meta       Dependency meta, as the Dependencies tab saves it.
	 * @param int[]  $categories Category term IDs.
	 * @return int Product ID.
	 */
	private static function add_product( $name, $meta = array(), $categories = array() ) {
		$product = new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_regular_price( '10' );
		$product->set_virtual( true );
		$product->set_category_ids( $categories );

		if ( $meta ) {
			$product->update_meta_data( '_dependency_selection_type', 'product_ids' );
		}
		foreach ( $meta as $key => $value ) {
			$product->update_meta_data( $key, $value );
		}

		return $product->save();
	}
}

WC_Docker_Provision_Manager::init();
