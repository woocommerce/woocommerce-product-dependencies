<?php
/**
 * Product Dependencies test case
 *
 * @package  WooCommerce Product Dependencies
 * @since    x.x.x
 */

/**
 * Base test case. Every test starts and ends as a guest with an empty cart and no notices.
 *
 * @class    WC_PD_Test_Case
 * @version  x.x.x
 */
class WC_PD_Test_Case extends WC_Unit_Test_Case {

	/**
	 * Set up the test.
	 */
	public function setUp(): void {
		parent::setUp();
		// PHPUnit has already printed output, so WooCommerce can't send its session cookie.
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		$this->reset_shopper();
	}

	/**
	 * Tear down the test.
	 */
	public function tearDown(): void {
		$this->reset_shopper();
		parent::tearDown();
	}

	/**
	 * Log out, and clear the cart and notices. They live in memory, so the database rollback keeps them.
	 */
	private function reset_shopper() {
		wp_set_current_user( 0 );
		WC()->cart->empty_cart();
		wc_clear_notices();
	}

	/**
	 * Create a simple product that depends on other products, saved the way the plugin stores it.
	 *
	 * @param int   $dependency_type      One of the WC_Product_Dependencies::DEPENDENCY_TYPE_* codes.
	 * @param int[] $required_product_ids Required product IDs.
	 * @return WC_Product
	 */
	protected function create_product_requiring_products( $dependency_type, $required_product_ids ) {
		$product = WC_Helper_Product::create_simple_product();
		$product->update_meta_data( '_dependency_type', $dependency_type );
		$product->update_meta_data( '_dependency_selection_type', 'product_ids' );
		$product->update_meta_data( '_tied_products', $required_product_ids );
		$product->save();

		return $product;
	}
}
