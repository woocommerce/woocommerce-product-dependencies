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
}
