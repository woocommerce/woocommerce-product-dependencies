<?php
/**
 * Store API tests.
 *
 * @package WooCommerce Product Dependencies
 */

/**
 * Checks that the Store API, which the cart and checkout blocks use, enforces the dependencies.
 *
 * @version x.x.x
 */
class WC_PD_Store_API_Tests extends WC_PD_Test_Case {

	/**
	 * Checkout creates an order only when the requirement is met. The product is already in the cart, as in a saved cart.
	 *
	 * @dataProvider provide_checkouts
	 *
	 * @param int    $type              Dependency type.
	 * @param string $notice            Part of the notice of this type.
	 * @param bool   $accepts_cart      Whether a required product in the cart is enough.
	 * @param bool   $accepts_ownership Whether a past order is enough.
	 * @param string $meta_key          Meta key of the required products or categories.
	 */
	public function test_checkout_needs_met_requirement( $type, $notice, $accepts_cart, $accepts_ownership, $meta_key ) {
		$category = $this->factory->term->create( array( 'taxonomy' => 'product_cat' ) );
		$required = $this->create_product( array( 'category_ids' => array( $category ) ) );
		$product  = $this->create_product();
		$product->update_meta_data( '_dependency_type', (string) $type );
		$product->update_meta_data( '_dependency_selection_type', '_tied_products' === $meta_key ? 'product_ids' : 'category_ids' );
		$product->update_meta_data( $meta_key, array( '_tied_products' === $meta_key ? $required->get_id() : $category ) );
		$product->save();

		$other = $this->factory->user->create( array( 'role' => 'customer' ) );
		$owner = $this->factory->user->create( array( 'role' => 'customer' ) );
		$order = wc_create_order( array( 'customer_id' => $owner ) );
		$order->add_product( $required );
		$order->set_status( 'completed' );
		$order->save();

		// Everyone checks out with the email of the owner. Only a login proves who bought the required product.
		$email    = get_userdata( $owner )->user_email;
		$shoppers = array(
			'guest'          => array( 0, false ),
			'other customer' => array( $other, false ),
			'owner'          => array( $owner, $accepts_ownership ),
		);

		foreach ( $shoppers as $shopper => list( $user_id, $accepted ) ) {
			wp_set_current_user( $user_id );

			WC()->cart->empty_cart();
			WC()->cart->add_to_cart( $product->get_id() );
			$this->check_checkout( $email, $accepted, $notice, "$shopper, required product not in cart" );

			WC()->cart->empty_cart();
			WC()->cart->add_to_cart( $required->get_id() );
			WC()->cart->add_to_cart( $product->get_id() );
			$this->check_checkout( $email, $accepted || $accepts_cart, $notice, "$shopper, required product in cart" );
		}
	}

	/**
	 * Checkout refuses two restricted products in a child category after the product that met their rule is removed.
	 */
	public function test_checkout_refuses_restricted_products_in_child_category() {
		$parent  = $this->factory->term->create( array( 'taxonomy' => 'product_cat' ) );
		$child   = $this->factory->term->create(
			array(
				'taxonomy' => 'product_cat',
				'parent'   => $parent,
			)
		);
		$machine = $this->create_product( array( 'category_ids' => array( $parent ) ) );
		$key     = WC()->cart->add_to_cart( $machine->get_id() );

		for ( $i = 0; $i < 2; $i++ ) {
			$product = $this->create_product( array( 'category_ids' => array( $child ) ) );
			$product->update_meta_data( '_dependency_type', (string) WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE );
			$product->update_meta_data( '_dependency_selection_type', 'category_ids' );
			$product->update_meta_data( '_tied_categories', array( $parent ) );
			$product->save();
			WC()->cart->add_to_cart( $product->get_id() );
		}

		WC()->cart->remove_cart_item( $key );
		$this->check_checkout( 'jane@example.com', false, 'is only available in combination with', 'Without the machine', 2 );
	}

	/**
	 * Every dependency type, by product and by category.
	 *
	 * @return array
	 */
	public function provide_checkouts() {
		$types = array(
			'ownership' => array( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, 'is restricted to customers who have previously purchased', false, true ),
			'purchase'  => array( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, 'is only available in combination with', true, false ),
			'either'    => array( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER, 'requires purchasing', true, true ),
		);
		$cases = array();

		foreach ( $types as $name => $type ) {
			$cases[ "$name by product" ]  = array_merge( $type, array( '_tied_products' ) );
			$cases[ "$name by category" ] = array_merge( $type, array( '_tied_categories' ) );
		}

		return $cases;
	}

	/**
	 * Place the order, and check that it is created or refused.
	 *
	 * @param string $email    Billing email.
	 * @param bool   $accepted Whether checkout must succeed.
	 * @param string $notice   Part of the notice when checkout is refused.
	 * @param string $message  Describes the case.
	 * @param int    $notices  Number of notices when checkout is refused.
	 */
	private function check_checkout( $email, $accepted, $notice, $message, $notices = 1 ) {
		$orders  = $this->count_orders();
		$request = new WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
		$request->set_header( 'Nonce', wp_create_nonce( 'wc_store_api' ) );
		$request->set_body_params(
			array(
				'billing_address' => array(
					'first_name' => 'Jane',
					'last_name'  => 'Doe',
					'address_1'  => '60 29th Street',
					'city'       => 'San Francisco',
					'state'      => 'CA',
					'postcode'   => '94110',
					'country'    => 'US',
					'phone'      => '123456789',
					'email'      => $email,
				),
			)
		);
		$response = rest_do_request( $request );
		$data     = $response->get_data();

		if ( $accepted ) {
			$this->assertSame( 200, $response->get_status(), $message . ': ' . wp_json_encode( $data ) );
			$this->assertSame( $orders + 1, $this->count_orders(), $message );
			return;
		}

		$this->assertSame( 409, $response->get_status(), $message . ': ' . wp_json_encode( $data ) );
		$this->assertStringContainsString( $notice, $data['message'], $message );
		$this->assertCount( $notices - 1, $data['additional_errors'] ?? array(), "$message: one notice for each refused product" );
		$this->assertSame( $orders, $this->count_orders(), $message );
	}

	/**
	 * Count all orders, drafts included.
	 *
	 * @return int
	 */
	private function count_orders() {
		return count(
			wc_get_orders(
				array(
					'limit'  => -1,
					'return' => 'ids',
					'status' => array_merge( array_keys( wc_get_order_statuses() ), array( 'wc-checkout-draft' ) ),
				)
			)
		);
	}

	/**
	 * Create a free, virtual product, so checkout needs no payment or shipping method.
	 *
	 * @param array $props Product properties.
	 * @return WC_Product
	 */
	private function create_product( $props = array() ) {
		return WC_Helper_Product::create_simple_product(
			true,
			array_merge(
				array(
					'virtual'       => true,
					'regular_price' => '0',
					'price'         => '0',
				),
				$props
			)
		);
	}
}
