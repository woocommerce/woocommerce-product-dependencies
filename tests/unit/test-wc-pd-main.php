<?php
/**
 * Main plugin tests.
 *
 * @package WooCommerce Product Dependencies
 */

/**
 * Checks that the plugin restricts real WooCommerce products in the cart.
 *
 * @version x.x.x
 */
class WC_PD_Main_Tests extends WC_PD_Test_Case {

	/**
	 * A product with a purchase dependency can be added only when the required product is in the cart.
	 */
	public function test_purchase_dependency_needs_required_product_in_cart() {
		$required = WC_Helper_Product::create_simple_product();
		$product  = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $required->get_id() ) );

		$this->assertFalse( $this->add_to_cart( $product ) );
		$this->assertCount( 1, wc_get_notices( 'error' ) );

		wc_clear_notices();

		$this->assertTrue( $this->add_to_cart( $required ) );
		$this->assertTrue( $this->add_to_cart( $product ) );
		$this->assertSame( array(), wc_get_notices( 'error' ) );
	}

	/**
	 * Removing the required product makes the cart check report the product that depends on it.
	 */
	public function test_cart_check_reports_product_without_its_required_product() {
		$required = WC_Helper_Product::create_simple_product();
		$product  = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $required->get_id() ) );

		$required_key = WC()->cart->add_to_cart( $required->get_id() );
		WC()->cart->add_to_cart( $product->get_id() );

		do_action( 'woocommerce_check_cart_items' );
		$this->assertSame( array(), wc_get_notices( 'error' ) );

		WC()->cart->remove_cart_item( $required_key );

		do_action( 'woocommerce_check_cart_items' );
		$this->assertCount( 1, wc_get_notices( 'error' ) );
	}

	/**
	 * A product with an ownership dependency is available only to a customer who bought the required product.
	 */
	public function test_ownership_dependency_needs_past_order() {
		$required = WC_Helper_Product::create_simple_product();
		$product  = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, array( $required->get_id() ) );
		$owner    = $this->factory->user->create( array( 'role' => 'customer' ) );
		$other    = $this->factory->user->create( array( 'role' => 'customer' ) );

		$order = wc_create_order( array( 'customer_id' => $owner ) );
		$order->add_product( $required );
		$order->set_status( 'completed' );
		$order->save();

		wp_set_current_user( $other );
		$this->assertFalse( $this->add_to_cart( $product ) );

		wp_set_current_user( $owner );
		$this->assertTrue( $this->add_to_cart( $product ) );
	}

	/**
	 * Orders are saved in the storage that this run asked for. With sync off, HPOS leaves only a placeholder post.
	 */
	public function test_orders_use_requested_storage() {
		$order     = wc_create_order();
		$post_type = 'hpos' === WC_PD_Unit_Tests_Bootstrap::get_order_storage() ? 'shop_order_placehold' : 'shop_order';

		$this->assertSame( $post_type, get_post_type( $order->get_id() ) );
	}

	/**
	 * Add a product to the cart the way the add-to-cart form does: only if every validation callback agrees.
	 *
	 * @param WC_Product $product Product to add.
	 * @return bool Whether the product was added.
	 */
	private function add_to_cart( $product ) {
		$valid = apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), 1 );

		return $valid && false !== WC()->cart->add_to_cart( $product->get_id() );
	}

	/**
	 * An unsupported WooCommerce version shows a notice. The checks stay on where the plugin can still run.
	 *
	 * @testWith ["11.3.0", "", true]
	 *           ["11.2.3", "notice-warning", true]
	 *           ["3.4.0", "notice-warning", true]
	 *           ["3.3.6", "notice-error", false]
	 *           ["2.6.14", "notice-error", false]
	 *
	 * @param string $version WooCommerce version.
	 * @param string $notice  Class of the expected notice, or empty for none.
	 * @param bool   $checks  Whether the plugin restricts products.
	 */
	public function test_checks_stay_on_with_unsupported_woocommerce( $version, $notice, $checks ) {
		$real_version = WC()->version;
		$plugin       = WC_Product_Dependencies();

		remove_all_actions( 'admin_notices' );
		remove_filter( 'woocommerce_add_to_cart_validation', array( $plugin, 'add_to_cart_validation' ), 10 );
		remove_action( 'woocommerce_check_cart_items', array( $plugin, 'check_cart_items' ), 1 );
		wp_set_current_user( $this->factory->user->create( array( 'role' => 'administrator' ) ) );

		WC()->version = $version;
		try {
			$plugin->plugins_loaded();
			ob_start();
			do_action( 'admin_notices' );
			$output = ob_get_clean();
		} finally {
			WC()->version = $real_version;
		}

		if ( $notice ) {
			$this->assertStringContainsString( $notice, $output );
			$this->assertStringContainsString( '11.3.0', $output );
		} else {
			$this->assertSame( '', $output );
		}

		$this->assertSame( $checks ? 10 : false, has_filter( 'woocommerce_add_to_cart_validation', array( $plugin, 'add_to_cart_validation' ) ) );
		$this->assertSame( $checks ? 1 : false, has_action( 'woocommerce_check_cart_items', array( $plugin, 'check_cart_items' ) ) );
	}
}
