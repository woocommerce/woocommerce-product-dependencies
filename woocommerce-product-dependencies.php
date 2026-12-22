<?php
/**
 * Plugin Name: WooCommerce Product Dependencies
 * Plugin URI: https://github.com/woocommerce/woocommerce-product-dependencies
 * Description: Restrict access to WooCommerce products, depending on the ownership and/or purchase of other, required products.
 * Version: 2.0.3
 * Author: WooCommerce
 * Author URI: https://woocommerce.com/
 *
 * Text Domain: woocommerce-product-dependencies
 * Domain Path: /languages/
 *
 * Requires at least: 7.1
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 *
 * WC requires at least: 11.3
 * WC tested up to: 11.4
 *
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package WooCommerce Product Dependencies
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable Universal.Files.SeparateFunctionsFromOO.Mixed -- The function returns the only instance of the class.

/**
 * Main plugin class. It adds all hooks and checks the dependencies.
 *
 * @version x.x.x
 */
class WC_Product_Dependencies {

	/**
	 * The single instance of the class.
	 *
	 * @var WC_Product_Dependencies|null
	 *
	 * @since 1.1.0
	 */
	protected static $_instance = null; // phpcs:ignore PSR2.Classes.PropertyDeclaration.Underscore -- Child classes can use the name.

	/**
	 * Product Dependencies version.
	 *
	 * @var string
	 */
	public $version = '2.0.3';

	/**
	 * Lowest WooCommerce version that we support.
	 *
	 * @var string
	 */
	private $required = '11.3.0';

	/**
	 * 'Ownership' dependency type code.
	 */
	const DEPENDENCY_TYPE_OWNERSHIP = 1;

	/**
	 * 'Purchase' dependency type code.
	 */
	const DEPENDENCY_TYPE_PURCHASE = 2;

	/**
	 * 'Either' dependency type code.
	 */
	const DEPENDENCY_TYPE_EITHER = 3;

	/**
	 * Main WC_Product_Dependencies instance.
	 *
	 * Ensures only one instance of WC_Product_Dependencies is loaded or can be loaded - @see 'WC_Product_Dependencies()'.
	 *
	 * @since  1.1.0
	 *
	 * @static
	 * @return WC_Product_Dependencies - Main instance
	 */
	public static function instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	/**
	 * Cloning is forbidden.
	 *
	 * @since 1.1.0
	 */
	public function __clone() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Foul!', 'woocommerce-product-dependencies' ), '1.1.0' );
	}

	/**
	 * Unserializing instances of this class is forbidden.
	 *
	 * @since 1.1.0
	 */
	public function __wakeup() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Foul!', 'woocommerce-product-dependencies' ), '1.1.0' );
	}

	/**
	 * Fire in the hole!
	 */
	public function __construct() {

		// Load plugin on 'plugins_loaded' hook.
		add_action( 'plugins_loaded', array( $this, 'plugins_loaded' ) );
	}

	/**
	 * The plugin url
	 *
	 * @return string
	 */
	public function plugin_url() {
		return plugins_url( basename( plugin_dir_path( __FILE__ ) ), basename( __FILE__ ) );
	}

	/**
	 * Initialize.
	 *
	 * @return void
	 */
	public function plugins_loaded() {

		// Core compatibility functions.
		require_once __DIR__ . '/includes/class-wc-pd-core-compatibility.php';

		if ( ! function_exists( 'WC' ) || version_compare( WC()->version, $this->required, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'wc_incompatibility_notice' ) );
		}

		// Keep the checks on unsupported versions, or customers could buy restricted products.
		if ( ! $this->can_check_dependencies() ) {
			return;
		}

		// Helper functions.
		require_once __DIR__ . '/includes/class-wc-pd-helpers.php';

		// Default notices.
		require_once __DIR__ . '/includes/class-wc-pd-notices.php';

		// Declare HPOS compatibility.
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );

		// Declare compatibility with the cart and checkout blocks.
		add_action( 'before_woocommerce_init', array( $this, 'declare_blocks_compatibility' ) );

		// Validate add-to-cart action.
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'add_to_cart_validation' ), 10, 3 );

		// Validate products in cart.
		add_action( 'woocommerce_check_cart_items', array( $this, 'check_cart_items' ), 1 );

		if ( is_admin() ) {

			// Admin jQuery.
			add_action( 'admin_enqueue_scripts', array( $this, 'dependencies_admin_scripts' ) );

			// Save admin options.
			add_action( 'woocommerce_admin_process_product_object', array( $this, 'process_product_data' ) );

			// Add the "Dependencies" tab in Product Data.
			add_filter( 'woocommerce_product_data_tabs', array( $this, 'dependencies_product_data_tab' ) );

			// Add the "Dependencies" tab content in Product Data.
			add_action( 'woocommerce_product_data_panels', array( $this, 'dependencies_product_data_panel' ) );
		}
	}

	/**
	 * Whether the plugin can run on this WooCommerce version. Before 3.4, saving a product would erase its required products and categories,
	 * because `woocommerce_wp_select()` can't show more than one selected value.
	 *
	 * @return bool
	 */
	private function can_check_dependencies() {
		return function_exists( 'WC' ) && version_compare( WC()->version, '3.4', '>=' );
	}

	/**
	 * Shows a notice when WooCommerce is missing or older than the versions that we support.
	 *
	 * @since x.x.x
	 *
	 * @return void
	 */
	public function wc_incompatibility_notice() {

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( $this->can_check_dependencies() ) {
			$type = 'warning';
			/* translators: %s: WooCommerce version */
			$notice = __( 'WooCommerce Product Dependencies requires at least WooCommerce <strong>%s</strong>. Your product restrictions still apply, but this version of WooCommerce is not supported. Please update WooCommerce.', 'woocommerce-product-dependencies' );
		} else {
			$type = 'error';
			/* translators: %s: WooCommerce version */
			$notice = __( 'WooCommerce Product Dependencies requires at least WooCommerce <strong>%s</strong>. Your product restrictions do not apply until you install and activate it.', 'woocommerce-product-dependencies' );
		}

		echo '<div class="notice notice-' . esc_attr( $type ) . '"><p>' . wp_kses_post( sprintf( $notice, $this->required ) ) . '</p></div>';
	}

	/**
	 * Does nothing. WordPress loads the translations.
	 *
	 * @deprecated  x.x.x  Not used by the plugin.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * Declare HPOS( Custom Order tables) compatibility.
	 *
	 * @return void
	 */
	public function declare_hpos_compatibility() {

		if ( ! class_exists( 'Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', plugin_basename( __FILE__ ), true );
	}

	/**
	 * Declare compatibility with the cart and checkout blocks.
	 *
	 * @since x.x.x
	 *
	 * @return void
	 */
	public function declare_blocks_compatibility() {

		if ( ! class_exists( 'Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', plugin_basename( __FILE__ ), true );
	}

	/**
	 * Include scripts.
	 *
	 * @return void
	 */
	public function dependencies_admin_scripts() {
		WC_PD_Admin::enqueue_scripts( $this );
	}

	/**
	 * Validates a product when adding to cart.
	 *
	 * @param  boolean $add      Whether earlier checks allow the product.
	 * @param  int     $item_id  Product ID.
	 * @param  int     $quantity Not used.
	 * @return boolean
	 */
	public function add_to_cart_validation( $add, $item_id, $quantity ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Public signature.
		return $add && $this->evaluate_dependencies( $item_id );
	}

	/**
	 * Validates cart contents.
	 *
	 * @return void
	 */
	public function check_cart_items() {

		$cart_items = WC()->cart->cart_contents;

		foreach ( $cart_items as $cart_item ) {
			$product = $cart_item['data'];
			$this->evaluate_dependencies( $product );
		}
	}

	/**
	 * Check conditions.
	 *
	 * @param  mixed $item Product or product ID.
	 * @return boolean|null Null when there is no product.
	 */
	public function evaluate_dependencies( $item ) {

		if ( is_a( $item, 'WC_Product' ) ) {

			if ( $item->is_type( 'variation' ) ) {
				$product_id = $item->get_parent_id();
				$product    = wc_get_product( $product_id );
			} else {
				$product_id = $item->get_id();
				$product    = $item;
			}
		} else {
			$product_id = absint( $item );
			$product    = wc_get_product( $product_id );
		}

		if ( ! $product ) {
			return null;
		}

		$dependency_notice = $this->get_dependency_notice( $product );
		$check             = $this->check_dependencies( $product, $product_id );

		if ( false === $check['result'] ) {

			/* @phpstan-ignore method.notFound (The session handler has the method. Its base class doesn't.) */
			if ( ! WC()->session->has_session() ) {
				// Generate a random customer ID.
				/* @phpstan-ignore method.notFound (The session handler has the method. Its base class doesn't.) */
				WC()->session->set_customer_session_cookie( true );
			}

			wc_add_notice( $dependency_notice ? $dependency_notice : WC_PD_Notices::get_default_notice( $product, $check ), 'error' );
		}

		return $check['result'];
	}

	/**
	 * Checks the dependencies of a product against the cart and the orders of the customer.
	 *
	 * @param  WC_Product $product    Product.
	 * @param  int        $product_id ID of the product.
	 * @return array<string, mixed> The result, and what the default notice needs when the result is false.
	 */
	private function check_dependencies( $product, $product_id ) {

		$tied_product_ids          = $this->get_tied_product_ids( $product );
		$tied_category_ids         = $this->get_tied_category_ids( $product );
		$dependency_selection_type = $this->get_dependency_selection_type( $product );

		$tied_products      = array();
		$dependencies_exist = false;

		// Ensure dependencies exist.
		if ( 'product_ids' === $dependency_selection_type ) {

			if ( ! empty( $tied_product_ids ) ) {
				foreach ( $tied_product_ids as $id ) {

					$tied_product = wc_get_product( $id );

					if ( $tied_product ) {
						$tied_products[ $id ] = $tied_product;
						$dependencies_exist   = true;
					}
				}
			}
		} elseif ( ! empty( $tied_category_ids ) ) {

			$product_categories   = (array) get_terms(
				array(
					'taxonomy' => 'product_cat',
					'get'      => 'all',
				)
			);
			$product_category_ids = wp_list_pluck( $product_categories, 'term_id' );
			$tied_category_ids    = array_intersect( $product_category_ids, $tied_category_ids );
			$dependencies_exist   = count( $tied_category_ids ) > 0;
		}

		if ( $dependencies_exist ) {

			$purchase_dependency_result  = false;
			$ownership_dependency_result = false;

			$purchased_product_ids = array();
			$purchased_cat_ids     = array();

			$dependency_type         = $this->get_dependency_type( $product );
			$dependency_relationship = $this->get_dependency_relationship( $product );

			$tied_product_ids  = array_keys( $tied_products );
			$has_multiple      = 'product_ids' === $dependency_selection_type ? count( $tied_products ) > 1 : count( $tied_category_ids ) > 1;
			$tied_ids          = 'product_ids' === $dependency_selection_type ? $tied_product_ids : $tied_category_ids;
			$owned_ids         = array();
			$owned_product_ids = array();

			// Check cart.
			if ( in_array( (int) $dependency_type, array( self::DEPENDENCY_TYPE_PURCHASE, self::DEPENDENCY_TYPE_EITHER ), true ) ) {

				$cart_contents = array_merge( (array) WC()->cart->cart_contents, $this->get_order_again_items() );
				$item_id       = $product_id;

				foreach ( $cart_contents as $cart_item ) {

					$product_id   = $cart_item['product_id'];
					$variation_id = $cart_item['variation_id'];

					if ( $product_id === $item_id || $variation_id === $item_id ) {
						continue;
					}

					if ( 'product_ids' === $dependency_selection_type ) {

						$matching_product_ids = array();

						foreach ( $tied_product_ids as $tied_product_id ) {
							// phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Saved IDs can be text, such as '00123'.
							if ( $tied_product_id == $product_id || $tied_product_id == $variation_id ) {
								$matching_product_ids[] = $tied_product_id;
							}
						}

						if ( count( $matching_product_ids ) ) {

							if ( 'or' === $dependency_relationship ) {
								$purchase_dependency_result = true;
								break;
							} else {
								$purchased_product_ids = array_unique( array_merge( $purchased_product_ids, $matching_product_ids ) );
							}
						}
					} else {

						$cart_item_product = $cart_item['data']->is_type( 'variation' ) ? wc_get_product( $cart_item['data']->get_parent_id() ) : $cart_item['data'];
						$cart_item_cat_ids = $cart_item_product->get_category_ids();

						// Restricted products count only for their own categories. They could unlock each other if they also counted for the parents.
						if ( ! $this->has_dependencies( $cart_item_product ) ) {
							$cart_item_cat_ids = $this->add_parent_category_ids( $cart_item_cat_ids );
						}

						$matching_cat_ids = array_intersect( $cart_item_cat_ids, $tied_category_ids );

						if ( count( $matching_cat_ids ) ) {

							if ( 'or' === $dependency_relationship ) {
								$purchase_dependency_result = true;
								break;
							} else {
								$purchased_cat_ids     = array_unique( array_merge( $purchased_cat_ids, array_filter( $matching_cat_ids ) ) );
								$purchased_product_ids = array_unique( array_merge( $purchased_product_ids, array_filter( array( $product_id, $variation_id ) ) ) );
							}
						}
					}
				}

				$purchased_ids = 'product_ids' === $dependency_selection_type ? $purchased_product_ids : $purchased_cat_ids;

				if ( 'and' === $dependency_relationship ) {
					if ( count( $purchased_ids ) >= count( $tied_ids ) ) {
						$purchase_dependency_result = true;
					}
				}
			}

			// Check ownership.
			if ( in_array( (int) $dependency_type, array( self::DEPENDENCY_TYPE_OWNERSHIP, self::DEPENDENCY_TYPE_EITHER ), true ) ) {

				if ( is_user_logged_in() ) {

					$current_user = wp_get_current_user();

					if ( 'category_ids' === $dependency_selection_type ) {
						$tied_product_ids = $this->get_product_ids_in_categories( $tied_category_ids );
					}

					if ( self::DEPENDENCY_TYPE_EITHER === $dependency_type && $purchase_dependency_result ) {

						$ownership_dependency_result = true;

					} else {

						$owned_product_ids = $this->customer_bought_products( $current_user->user_email, $current_user->ID, $tied_product_ids );

						// Find all categories that these products belong to and then compare against the set of required categories.
						if ( 'and' === $dependency_relationship && $has_multiple ) {

							if ( 'category_ids' === $dependency_selection_type ) {
								$owned_term_ids = wp_get_object_terms( $owned_product_ids, 'product_cat', array( 'fields' => 'ids' ) );
								$owned_ids      = is_wp_error( $owned_term_ids ) ? array() : $this->add_parent_category_ids( $owned_term_ids );
								$owned_ids      = array_unique( array_merge( $owned_ids, $purchased_cat_ids ) );
							}

							if ( self::DEPENDENCY_TYPE_EITHER === $dependency_type ) {
								$owned_product_ids = array_unique( array_merge( $owned_product_ids, $purchased_product_ids ) );
							}

							if ( 'product_ids' === $dependency_selection_type ) {
								$owned_ids = $owned_product_ids;
							}

							$owned_ids = array_intersect( $owned_ids, $tied_ids );

							$ownership_dependency_result = count( $owned_ids ) >= count( $tied_ids );

							if ( $ownership_dependency_result ) {
								$purchase_dependency_result = true;
							}
						} else {
							$ownership_dependency_result = count( $owned_product_ids );
						}
					}
				}
			}

			return array(
				'result'            => $ownership_dependency_result || $purchase_dependency_result,
				'selection_type'    => $dependency_selection_type,
				'type'              => $dependency_type,
				'relationship'      => $dependency_relationship,
				'has_multiple'      => $has_multiple,
				'tied_products'     => $tied_products,
				'tied_ids'          => $tied_ids,
				'owned_ids'         => $owned_ids,
				'owned_product_ids' => $owned_product_ids,
			);
		}

		return array( 'result' => true );
	}

	/**
	 * Dependency relationship:
	 * - 'or':   Ownership/purchase of any product required.
	 * - 'and':  Ownership/purhase of all products required.
	 *
	 * @param  WC_Product $product Product.
	 * @return string
	 */
	public function get_dependency_relationship( $product ) {
		/**
		 * Filters whether a customer needs any or all of the required products or categories.
		 *
		 * @since 1.2.0
		 *
		 * @param string     $relationship Either `or` or `and`.
		 * @param WC_Product $product      Product with the dependencies.
		 */
		return apply_filters( 'wc_pd_dependency_relationship', 'or', $product );
	}

	/**
	 * Returns an array with all dependent product ids.
	 *
	 * @since  1.2.0
	 *
	 * @param  WC_Product $product Product.
	 * @return array<scalar>
	 */
	public function get_tied_product_ids( $product ) {
		$dependent_ids = $product->get_meta( '_tied_products', true );
		return $this->parse_ids( $dependent_ids );
	}

	/**
	 * Returns an array with all saved category ids.
	 *
	 * @since  1.2.0
	 *
	 * @param  WC_Product $product Product.
	 * @return array<scalar>
	 */
	public function get_tied_category_ids( $product ) {
		$category_ids = $product->get_meta( '_tied_categories', true );
		return $this->parse_ids( $category_ids );
	}

	/**
	 * Returns the unique IDs in a saved list.
	 *
	 * The plugin saves arrays, but an import or custom code can leave text, such as '12' or '12,34'.
	 * Text without IDs names no requirement, so it's the same as an empty list.
	 *
	 * @param  mixed $ids Saved value.
	 * @return array<scalar>
	 */
	private function parse_ids( $ids ) {

		if ( empty( $ids ) ) {
			return array();
		}

		if ( ! is_array( $ids ) ) {
			$ids = is_scalar( $ids ) ? array_filter( wp_parse_id_list( (string) $ids ) ) : array();
		}

		return array_unique( array_filter( $ids, 'is_scalar' ) );
	}

	/**
	 * Returns the product dependency selection type.
	 *
	 * @since  1.2.0
	 *
	 * @param  WC_Product $product Product.
	 * @return string      $selection_type
	 */
	public function get_dependency_selection_type( $product ) {
		$selection_type = $product->get_meta( '_dependency_selection_type', true );
		$selection_type = in_array( $selection_type, array( 'product_ids', 'category_ids' ), true ) ? $selection_type : 'product_ids';

		return $selection_type;
	}

	/**
	 * Returns the custom dependency notice.
	 *
	 * @since  1.2.0
	 *
	 * @param  WC_Product $product Product.
	 * @return string      $notice
	 */
	public function get_dependency_notice( $product ) {
		$notice = $product->get_meta( '_dependency_notice', true );
		return is_scalar( $notice ) ? (string) $notice : '';
	}

	/**
	 * Returns the product dependency type.
	 *
	 * @since  1.2.0
	 *
	 * @param  WC_Product $product Product.
	 * @return int         $type
	 */
	public function get_dependency_type( $product ) {
		$type = absint( $product->get_meta( '_dependency_type', true ) );
		$type = in_array( $type, array( self::DEPENDENCY_TYPE_OWNERSHIP, self::DEPENDENCY_TYPE_PURCHASE, self::DEPENDENCY_TYPE_EITHER ), true ) ? $type : self::DEPENDENCY_TYPE_EITHER;

		return $type;
	}

	/**
	 * Whether a product requires other products or categories.
	 *
	 * @param  WC_Product $product Product.
	 * @return bool
	 */
	private function has_dependencies( $product ) {
		$ids = 'product_ids' === $this->get_dependency_selection_type( $product ) ? $this->get_tied_product_ids( $product ) : $this->get_tied_category_ids( $product );

		return ! empty( $ids );
	}

	/**
	 * Adds the parents of categories, at every level. A product in a child category also counts for its parents.
	 *
	 * @param  array<mixed> $category_ids Category IDs.
	 * @return array<mixed>
	 */
	private function add_parent_category_ids( $category_ids ) {

		foreach ( $category_ids as $category_id ) {
			$category_ids = array_merge( $category_ids, get_ancestors( $category_id, 'product_cat', 'taxonomy' ) );
		}

		return array_unique( $category_ids );
	}

	/**
	 * Get all product IDs that belong to the specified categories, including their child categories.
	 *
	 * @param  array<scalar> $category_ids Category IDs.
	 * @return array<mixed>
	 */
	private function get_product_ids_in_categories( $category_ids ) {

		$query_results = new WP_Query(
			array(
				'post_type'      => array( 'product', 'product_variation' ),
				'fields'         => 'ids',
				'post_status'    => get_post_stati(), // A past order counts even if the product is no longer published.
				'posts_per_page' => -1,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Only this query finds products by category.
					array(
						'taxonomy' => 'product_cat',
						'field'    => 'term_id',
						'terms'    => $category_ids,
						'operator' => 'IN',
					),
				),
			)
		);

		return (array) $query_results->posts;
	}

	/**
	 * Returns the items that "Order again" is about to add to the cart, in the format of cart items.
	 *
	 * WooCommerce validates every item of the past order before it adds any of them to the cart.
	 * The items count only for that validation, so the cart and checkout still need the real products.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_order_again_items() {

		if ( ! isset( $_GET['order_again'], $_GET['_wpnonce'] ) || ! is_user_logged_in() || ! doing_filter( 'woocommerce_add_to_cart_validation' ) ) {
			return array();
		}

		// With a valid nonce, WooCommerce fills the cart and redirects before it handles any other request.
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'woocommerce-order_again' ) ) {
			return array();
		}

		$order = wc_get_order( absint( $_GET['order_again'] ) );
		$items = array();

		if ( ! $order instanceof WC_Order || $order->get_user_id() !== get_current_user_id() ) {
			return array();
		}

		foreach ( $order->get_items() as $item ) {

			$product = $item instanceof WC_Order_Item_Product ? $item->get_product() : null;

			if ( $product instanceof WC_Product && $product->is_in_stock() && $product->is_purchasable() ) {
				$items[] = array(
					'product_id'   => $item->get_product_id(),
					'variation_id' => $item->get_variation_id(),
					'data'         => $product,
				);
			}
		}

		return $items;
	}

	/**
	 * Returns the subset of product IDs that a customer has bought.
	 *
	 * Uses 'wc_customer_bought_product', which supports both HPOS and legacy order storage.
	 *
	 * @since  1.2.0
	 *
	 * @param  string       $customer_email Email address.
	 * @param  int          $user_id        User ID.
	 * @param  array<mixed> $product_ids    Product IDs.
	 * @return array<mixed>
	 */
	private function customer_bought_products( $customer_email, $user_id, $product_ids ) {

		/**
		 * Filters the required products that a customer has bought, before the plugin looks for them.
		 *
		 * @since 1.2.0
		 *
		 * @param array|null $results        Bought product IDs, or null to look for them.
		 * @param string     $customer_email Email address.
		 * @param int        $user_id        User ID.
		 * @param array      $product_ids    Required product IDs.
		 */
		$results = apply_filters( 'wc_pd_pre_customer_bought_products', null, $customer_email, $user_id, $product_ids );

		if ( null !== $results ) {
			return $results;
		}

		$results = array();

		foreach ( $product_ids as $product_id ) {
			if ( wc_customer_bought_product( $customer_email, $user_id, $product_id ) ) {
				$results[] = $product_id;
			}
		}

		return $results;
	}

	/*
	|--------------------------------------------------------------------------
	| Admin Filters.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Add Product Data tab.
	 *
	 * @deprecated  x.x.x  Not used by the plugin. Use dependencies_product_data_tab().
	 *
	 * @return void
	 */
	public function dependencies_product_data_panel_tab() {
		echo '<li class="tied_products_tab related_product_options linked_product_options"><a href="#tied_products_data">' . esc_html__( 'Dependencies', 'woocommerce-product-dependencies' ) . '</a></li>';
	}

	/**
	 * Add the "Product Dependencies" panel tab.
	 *
	 * @param  array<string, array<string, mixed>> $tabs Product data tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public function dependencies_product_data_tab( $tabs ) {
		return WC_PD_Admin::add_tab( $tabs );
	}

	/**
	 * Add Product Data tab section.
	 *
	 * @return void
	 */
	public function dependencies_product_data_panel() {
		WC_PD_Admin::render_panel( $this );
	}

	/**
	 * Save dependencies data. WC >= 2.7.
	 *
	 * @param  WC_Product $product Product.
	 * @return void
	 */
	public function process_product_data( $product ) {

		foreach ( WC_PD_Admin::get_posted_meta() as $key => $value ) {
			if ( null === $value ) {
				$product->delete_meta_data( $key );
			} else {
				$product->update_meta_data( $key, $value );
			}
		}
	}

	/**
	 * Save dependencies meta. WC <= 2.6.
	 *
	 * @deprecated  x.x.x  Not used by the plugin. Use process_product_data().
	 *
	 * @param  int<1, max> $post_id Product ID.
	 * @param  WP_Post     $post    Not used.
	 * @return void
	 */
	public function process_meta( $post_id, $post ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Public signature.

		foreach ( WC_PD_Admin::get_posted_meta() as $key => $value ) {
			if ( null === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}
	}

	/*
	|--------------------------------------------------------------------------
	| Deprecated methods.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Check conditions.
	 *
	 * @deprecated  1.1.0
	 *
	 * @param  int $id Product ID.
	 * @return boolean|null
	 */
	public function woo_tied_evaluate_access( $id ) {
		_deprecated_function( __METHOD__ . '()', '1.1.0', __CLASS__ . '::evaluate_access()' );
		return WC_Product_Dependencies()->evaluate_dependencies( $id );
	}
}

/**
 * Returns the main instance of WC_Product_Dependencies to prevent the need to use globals.
 *
 * @since  1.1.0
 * @return WC_Product_Dependencies
 */
function WC_Product_Dependencies() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Public name.
	return WC_Product_Dependencies::instance();
}

// Always loaded: other code can call the public methods that use it at any time.
require_once __DIR__ . '/includes/admin/class-wc-pd-admin.php';

// Backwards compatibility with v1.0.
$GLOBALS['woocommerce_restricted_access'] = WC_Product_Dependencies();
