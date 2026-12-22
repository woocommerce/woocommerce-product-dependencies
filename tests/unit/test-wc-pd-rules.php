<?php
/**
 * Dependency rule tests.
 *
 * @package WooCommerce Product Dependencies
 */

/**
 * Checks who can buy a product with dependencies, using real products, orders, customers and carts.
 *
 * Ownership tests read the order storage chosen with `WC_PD_TEST_ORDER_STORAGE`, so CI runs them on legacy and HPOS storage.
 *
 * @version x.x.x
 */
class WC_PD_Rules_Tests extends WC_PD_Test_Case {

	/**
	 * Each dependency type accepts the cart, past orders of the customer, or both.
	 *
	 * @dataProvider provide_dependency_types
	 *
	 * @param int  $type              Dependency type.
	 * @param bool $accepts_cart      Whether a required product in the cart is enough.
	 * @param bool $accepts_ownership Whether a past order is enough.
	 */
	public function test_type_decides_between_cart_and_past_orders( $type, $accepts_cart, $accepts_ownership ) {
		$category = $this->create_category();
		$required = $this->create_product( array( $category ) );
		$owner    = $this->create_customer();
		$other    = $this->create_customer();

		$this->create_order( $required, array( 'customer_id' => $owner ) );
		$this->create_order( $this->create_product(), array( 'customer_id' => $other ) );

		$products = array(
			'by product'  => $this->create_product_requiring_products( $type, array( $required->get_id() ) ),
			'by category' => $this->create_product_requiring_categories( $type, array( $category ) ),
		);

		foreach ( $products as $label => $product ) {
			WC()->cart->empty_cart();

			wp_set_current_user( 0 );
			$this->assertFalse( $this->can_buy( $product ), "Guest with an empty cart, $label" );

			wp_set_current_user( $other );
			$this->assertFalse( $this->can_buy( $product ), "Customer who bought something else, $label" );

			wp_set_current_user( $owner );
			$this->assertSame( $accepts_ownership, $this->can_buy( $product ), "Owner with an empty cart, $label" );

			WC()->cart->add_to_cart( $required->get_id() );

			wp_set_current_user( 0 );
			$this->assertSame( $accepts_cart, $this->can_buy( $product ), "Guest with the required product in the cart, $label" );

			wp_set_current_user( $other );
			$this->assertSame( $accepts_cart, $this->can_buy( $product ), "Customer with the required product in the cart, $label" );
		}
	}

	/**
	 * Dependency types, and what each accepts.
	 *
	 * @return array
	 */
	public function provide_dependency_types() {
		return array(
			'ownership' => array( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, false, true ),
			'purchase'  => array( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, true, false ),
			'either'    => array( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER, true, true ),
		);
	}

	/**
	 * With several products or categories in the cart, one of them is enough, unless the filter asks for all.
	 *
	 * @dataProvider provide_relationships
	 *
	 * @param string $relationship Relationship between the requirements.
	 * @param string $selection    Whether the rule lists products or categories.
	 */
	public function test_relationship_in_cart( $relationship, $selection ) {
		list( $product, $first, $second ) = $this->create_product_with_two_requirements( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, $selection );
		if ( 'and' === $relationship ) {
			$this->require_all( $product );
		}

		$this->assertFalse( $this->can_buy( $product ) );

		foreach ( array( $first, $second ) as $required ) {
			WC()->cart->empty_cart();
			WC()->cart->add_to_cart( $required->get_id() );
			$this->assertSame( 'or' === $relationship, $this->can_buy( $product ) );
		}

		WC()->cart->add_to_cart( $first->get_id() );
		$this->assertTrue( $this->can_buy( $product ) );
	}

	/**
	 * With several products or categories in past orders, one of them is enough, unless the filter asks for all.
	 *
	 * @dataProvider provide_relationships
	 *
	 * @param string $relationship Relationship between the requirements.
	 * @param string $selection    Whether the rule lists products or categories.
	 */
	public function test_relationship_in_past_orders( $relationship, $selection ) {
		list( $product, $first, $second ) = $this->create_product_with_two_requirements( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, $selection );
		if ( 'and' === $relationship ) {
			$this->require_all( $product );
		}

		$owner_of_first  = $this->create_customer();
		$owner_of_second = $this->create_customer();
		$owner_of_both   = $this->create_customer();

		$this->create_order( $first, array( 'customer_id' => $owner_of_first ) );
		$this->create_order( $second, array( 'customer_id' => $owner_of_second ) );
		$this->create_order( $first, array( 'customer_id' => $owner_of_both ) );
		$this->create_order( $second, array( 'customer_id' => $owner_of_both ) );

		foreach ( array( $owner_of_first, $owner_of_second ) as $owner ) {
			wp_set_current_user( $owner );
			$this->assertSame( 'or' === $relationship, $this->can_buy( $product ) );
		}

		wp_set_current_user( $owner_of_both );
		$this->assertTrue( $this->can_buy( $product ) );
	}

	/**
	 * Relationships, by product and by category.
	 *
	 * @return array
	 */
	public function provide_relationships() {
		return array(
			'or by product'   => array( 'or', 'product_ids' ),
			'or by category'  => array( 'or', 'category_ids' ),
			'and by product'  => array( 'and', 'product_ids' ),
			'and by category' => array( 'and', 'category_ids' ),
		);
	}

	/**
	 * The "Either" type combines what the customer owns with what is in the cart to meet an `and` relationship.
	 *
	 * @testWith ["product_ids"]
	 *           ["category_ids"]
	 *
	 * @param string $selection Whether the rule lists products or categories.
	 */
	public function test_either_combines_past_orders_and_cart( $selection ) {
		list( $product, $first, $second ) = $this->create_product_with_two_requirements( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER, $selection );
		$this->require_all( $product );

		$owner = $this->create_customer();
		$this->create_order( $first, array( 'customer_id' => $owner ) );

		wp_set_current_user( $owner );
		$this->assertFalse( $this->can_buy( $product ), 'Owner of one requirement' );

		WC()->cart->add_to_cart( $first->get_id() );
		$this->assertFalse( $this->can_buy( $product ), 'Owner with the same requirement in the cart' );

		WC()->cart->empty_cart();
		WC()->cart->add_to_cart( $second->get_id() );
		$this->assertTrue( $this->can_buy( $product ), 'Owner with the other requirement in the cart' );

		wp_set_current_user( 0 );
		$this->assertFalse( $this->can_buy( $product ), 'Guest' );
	}

	/**
	 * Every product in a required category counts, not only the newest ones that fit on a page of posts.
	 */
	public function test_past_order_of_oldest_product_in_large_category() {
		$category = $this->create_category();
		$oldest   = $this->create_product( array( $category ) );
		$oldest->set_date_created( '2020-01-01' );
		$oldest->save();
		$product = $this->create_product_requiring_categories( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, array( $category ) );
		$owner   = $this->create_customer();
		$this->create_order( $oldest, array( 'customer_id' => $owner ) );
		update_option( 'posts_per_page', 2 );

		$this->create_product( array( $category ) );
		$this->create_product( array( $category ) );

		wp_set_current_user( $owner );
		$this->assertTrue( $this->can_buy( $product ) );

		wp_set_current_user( $this->create_customer() );
		$this->assertFalse( $this->can_buy( $product ) );
	}

	/**
	 * A past order still counts for a required category after the product is no longer published, as it does for a required product.
	 *
	 * @testWith ["draft"]
	 *           ["pending"]
	 *           ["private"]
	 *           ["trash"]
	 *           ["pd-archived"]
	 *
	 * @param string $status Status of the purchased product.
	 */
	public function test_past_order_of_unpublished_product( $status ) {
		register_post_status( 'pd-archived' );
		$category  = $this->create_category();
		$purchased = $this->create_product( array( $category ) );
		$owner     = $this->create_customer();
		$products  = array(
			'by product'  => $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, array( $purchased->get_id() ) ),
			'by category' => $this->create_product_requiring_categories( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, array( $category ) ),
		);
		$this->create_order( $purchased, array( 'customer_id' => $owner ) );
		wp_update_post(
			array(
				'ID'          => $purchased->get_id(),
				'post_status' => $status,
			)
		);
		$this->assertSame( $status, get_post_status( $purchased->get_id() ) );

		foreach ( $products as $label => $product ) {
			wp_set_current_user( $owner );
			$this->assertTrue( $this->can_buy( $product ), "Owner, $label" );

			wp_set_current_user( $this->create_customer() );
			$this->assertFalse( $this->can_buy( $product ), "Customer who bought nothing, $label" );
		}
	}

	/**
	 * A product in a child category meets a rule on its parent category, in the cart and in past orders. The reverse doesn't.
	 *
	 * @testWith ["or"]
	 *           ["and"]
	 *
	 * @param string $relationship Relationship between the requirements.
	 */
	public function test_product_in_child_category( $relationship ) {
		$parent     = $this->create_category();
		$child      = $this->factory->term->create(
			array(
				'taxonomy' => 'product_cat',
				'parent'   => $parent,
			)
		);
		$grandchild = $this->factory->term->create(
			array(
				'taxonomy' => 'product_cat',
				'parent'   => $child,
			)
		);
		$categories = 'and' === $relationship ? array( $child, $this->create_category() ) : array( $child );
		$product    = $this->create_product_requiring_categories( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER, $categories );
		if ( 'and' === $relationship ) {
			$this->require_all( $product );
		}

		foreach ( array(
			array( $grandchild, true ),
			array( $parent, false ),
		) as list( $category, $counts ) ) {
			$required   = $this->create_product( array( $category ) );
			$others     = 'and' === $relationship ? array( $this->create_product( array( $categories[1] ) ) ) : array();
			$owner      = $this->create_customer();
			$part_owner = $this->create_customer();

			wp_set_current_user( 0 );
			WC()->cart->empty_cart();
			foreach ( array_merge( array( $required ), $others ) as $item ) {
				WC()->cart->add_to_cart( $item->get_id() );
				$this->create_order( $item, array( 'customer_id' => $owner ) );
			}
			$this->assertSame( $counts, $this->can_buy( $product ), 'Cart' );

			WC()->cart->empty_cart();
			wp_set_current_user( $owner );
			$this->assertSame( $counts, $this->can_buy( $product ), 'Past orders' );

			if ( $others ) {
				$this->create_order( $required, array( 'customer_id' => $part_owner ) );
				wp_set_current_user( $part_owner );
				$this->assertFalse( $this->can_buy( $product ), 'Past order from one of two categories' );
			}
		}
	}

	/**
	 * A restricted product in a child category doesn't count for the parent category, or restricted products could unlock each other.
	 *
	 * @testWith ["product", 1]
	 *           ["product", 2]
	 *           ["category", 1]
	 *           ["other category", 1]
	 *           ["variable product", 1]
	 *
	 * @param string $second Rule of the second product: how it needs the first product.
	 * @param int    $levels How many levels the products are below the required category.
	 */
	public function test_restricted_products_in_child_category_do_not_unlock_each_other( $second, $levels ) {
		$purchase = WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE;
		$either   = WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER;
		$required = $this->create_category();
		$other    = $this->create_category();
		$machine  = $this->create_product( array( $required, $other ) );
		$product  = $this->restrict_product( $this->create_product( array( $this->create_child_category( $required, $levels ) ) ), $purchase, 'category_ids', array( $required ) );
		$child    = $this->create_child_category( $required, $levels );

		if ( 'product' === $second ) {
			$accessory = $this->restrict_product( $this->create_product( array( $child ) ), $purchase, 'product_ids', array( $product->get_id() ) );
		} elseif ( 'category' === $second ) {
			$accessory = $this->restrict_product( $this->create_product( array( $child ) ), $either, 'category_ids', array( $required ) );
		} elseif ( 'other category' === $second ) {
			$product->set_category_ids( array( $this->create_child_category( $other, $levels ) ) );
			$product->save();
			$accessory = $this->restrict_product( $this->create_product( array( $child ) ), $purchase, 'category_ids', array( $other ) );
		} else {
			list( $variable, $variation ) = $this->create_variable_product();
			$variable->set_category_ids( array( $child ) );
			$accessory = $this->restrict_product( $variable, $purchase, 'category_ids', array( $required ) );
		}

		WC()->cart->add_to_cart( $machine->get_id() );
		WC()->cart->add_to_cart( $product->get_id() );
		if ( 'variable product' === $second ) {
			$this->add_variation_to_cart( $variation );
		} else {
			WC()->cart->add_to_cart( $accessory->get_id() );
		}
		$this->assertCount( 3, WC()->cart->get_cart() );
		$this->assertSame( 0, $this->count_cart_errors(), 'With the machine' );

		WC()->cart->remove_cart_item( WC()->cart->find_product_in_cart( WC()->cart->generate_cart_id( $machine->get_id() ) ) );
		$this->assertCount( 2, WC()->cart->get_cart() );
		$this->assertGreaterThan( 0, $this->count_cart_errors(), 'Without the machine' );
	}

	/**
	 * When all categories are required, a restricted product in the cart counts only for its own categories, not for their parents.
	 */
	public function test_restricted_product_in_cart_counts_only_for_its_own_categories() {
		$own      = $this->create_category();
		$parent   = $this->create_category();
		$in_cart  = $this->create_product( array( $own, $this->create_child_category( $parent ) ) );
		$product  = $this->create_product_requiring_categories( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER, array( $own, $parent ) );
		$customer = $this->create_customer();
		$this->require_all( $product );
		wp_set_current_user( $customer );
		WC()->cart->add_to_cart( $in_cart->get_id() );

		$this->assertTrue( $this->can_buy( $product ), 'Without its own requirement' );

		$this->restrict_product( $in_cart, WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, 'product_ids', array( $this->create_product()->get_id() ) );
		WC()->cart->empty_cart();
		WC()->cart->add_to_cart( $in_cart->get_id() );
		$this->assertFalse( $this->can_buy( $product ), 'With its own requirement' );

		$this->create_order( $this->create_product( array( $parent ) ), array( 'customer_id' => $customer ) );
		$this->assertTrue( $this->can_buy( $product ), 'With a past order for the parent category' );
	}

	/**
	 * One product that is in all required categories meets the whole rule, in the cart and in past orders.
	 */
	public function test_one_product_in_all_required_categories() {
		$categories = array( $this->create_category(), $this->create_category() );
		$required   = $this->create_product( $categories );
		$product    = $this->create_product_requiring_categories( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER, $categories );
		$owner      = $this->create_customer();
		$this->require_all( $product );
		$this->create_order( $required, array( 'customer_id' => $owner ) );

		$this->assertFalse( $this->can_buy( $product ) );

		wp_set_current_user( $owner );
		$this->assertTrue( $this->can_buy( $product ), 'Past order' );

		wp_set_current_user( 0 );
		WC()->cart->add_to_cart( $required->get_id() );
		$this->assertTrue( $this->can_buy( $product ), 'Cart' );
	}

	/**
	 * A product keeps both lists when the store owner switches between them. Only the selected list counts.
	 */
	public function test_only_selected_list_counts() {
		$category    = $this->create_category();
		$listed      = $this->create_product();
		$in_category = $this->create_product( array( $category ) );
		$by_product  = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $listed->get_id() ) );
		$by_category = $this->create_product_requiring_categories( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $category ) );

		$by_product->update_meta_data( '_tied_categories', array( $category ) );
		$by_product->save();
		$by_category->update_meta_data( '_tied_products', array( $listed->get_id() ) );
		$by_category->save();

		WC()->cart->add_to_cart( $listed->get_id() );
		$this->assertTrue( $this->can_buy( $by_product ) );
		$this->assertFalse( $this->can_buy( $by_category ) );

		WC()->cart->empty_cart();
		WC()->cart->add_to_cart( $in_category->get_id() );
		$this->assertFalse( $this->can_buy( $by_product ) );
		$this->assertTrue( $this->can_buy( $by_category ) );
	}

	/**
	 * A required variable product is matched by any of its variations, in the cart and in past orders.
	 */
	public function test_variable_product_as_requirement() {
		list( $variable, $variation ) = $this->create_variable_product();
		$product                      = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER, array( $variable->get_id() ) );
		$owner                        = $this->create_customer();
		$this->create_order( $variation, array( 'customer_id' => $owner ) );

		$this->assertFalse( $this->can_buy( $product ) );

		wp_set_current_user( $owner );
		$this->assertTrue( $this->can_buy( $product ), 'Past order' );

		wp_set_current_user( 0 );
		$this->add_variation_to_cart( $variation );
		$this->assertTrue( $this->can_buy( $product ), 'Cart' );
	}

	/**
	 * A required variation is matched only by that variation, not by another one of the same product.
	 */
	public function test_single_variation_as_requirement() {
		list( , $variation, $other_variation ) = $this->create_variable_product();
		$product                               = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER, array( $variation->get_id() ) );
		$owner                                 = $this->create_customer();
		$other_owner                           = $this->create_customer();
		$this->create_order( $variation, array( 'customer_id' => $owner ) );
		$this->create_order( $other_variation, array( 'customer_id' => $other_owner ) );

		wp_set_current_user( $other_owner );
		$this->assertFalse( $this->can_buy( $product ), 'Past order of the other variation' );

		wp_set_current_user( $owner );
		$this->assertTrue( $this->can_buy( $product ), 'Past order' );

		wp_set_current_user( 0 );
		$this->add_variation_to_cart( $other_variation );
		$this->assertFalse( $this->can_buy( $product ), 'Other variation in the cart' );

		$this->add_variation_to_cart( $variation );
		$this->assertTrue( $this->can_buy( $product ), 'Cart' );
	}

	/**
	 * When all required products are needed, a variation in the cart counts once, whether the rule lists it or its parent.
	 *
	 * @testWith ["parent", 2]
	 *           ["parent", 3]
	 *           ["variation", 2]
	 *           ["variation", 3]
	 *
	 * @param string $listed Whether the rule lists the variable product or its variation.
	 * @param int    $type   Dependency type.
	 */
	public function test_variation_in_cart_counts_once( $listed, $type ) {
		list( $variable, $variation, $other_variation ) = $this->create_variable_product();

		$other    = $this->create_product();
		$required = 'parent' === $listed ? $variable : $variation;
		$product  = $this->create_product_requiring_products( $type, array( $required->get_id(), $other->get_id() ) );
		$this->require_all( $product );

		$this->add_variation_to_cart( $variation );
		$this->assertFalse( $this->can_buy( $product ), 'One of two required products' );

		$this->add_variation_to_cart( $other_variation );
		$this->assertFalse( $this->can_buy( $product ), 'Two variations of the same required product' );

		WC()->cart->add_to_cart( $other->get_id() );
		$this->assertTrue( $this->can_buy( $product ), 'Both required products' );
	}

	/**
	 * A variation in the cart meets both requirements of a rule that lists it and its parent.
	 */
	public function test_variation_in_cart_when_rule_lists_it_and_its_parent() {
		list( $variable, $variation ) = $this->create_variable_product();
		$product                      = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $variable->get_id(), $variation->get_id() ) );
		$this->require_all( $product );

		$this->add_variation_to_cart( $variation );
		$this->assertTrue( $this->can_buy( $product ) );
	}

	/**
	 * Saved IDs can be text, even with leading zeros. They still match the products in the cart when all are needed.
	 */
	public function test_required_ids_saved_as_text_match_cart() {
		$first   = $this->create_product();
		$second  = $this->create_product();
		$product = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( '00' . $first->get_id(), (string) $second->get_id() ) );
		$this->require_all( $product );

		WC()->cart->add_to_cart( $first->get_id() );
		$this->assertFalse( $this->can_buy( $product ) );

		WC()->cart->add_to_cart( $second->get_id() );
		$this->assertTrue( $this->can_buy( $product ) );
	}

	/**
	 * A variation belongs to the categories of its parent, in the cart and in past orders.
	 */
	public function test_variation_matches_required_category_of_its_parent() {
		$category                     = $this->create_category();
		list( $variable, $variation ) = $this->create_variable_product();
		$variable->set_category_ids( array( $category ) );
		$variable->save();
		$product = $this->create_product_requiring_categories( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER, array( $category ) );
		$owner   = $this->create_customer();
		$this->create_order( $variation, array( 'customer_id' => $owner ) );

		$this->assertFalse( $this->can_buy( $product ) );

		wp_set_current_user( $owner );
		$this->assertTrue( $this->can_buy( $product ), 'Past order' );

		wp_set_current_user( 0 );
		$this->add_variation_to_cart( $variation );
		$this->assertTrue( $this->can_buy( $product ), 'Cart' );
	}

	/**
	 * A restricted variable product keeps its settings on the parent. They apply to its variations in the cart.
	 */
	public function test_restricted_variable_product() {
		$required                     = $this->create_product();
		list( $variable, $variation ) = $this->create_variable_product();
		$this->restrict_product( $variable, WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, 'product_ids', array( $required->get_id() ) );

		$this->assertFalse( $this->can_buy( $variable ) );

		$this->add_variation_to_cart( $variation );
		$this->assertSame( 1, $this->count_cart_errors() );

		WC()->cart->add_to_cart( $required->get_id() );
		$this->assertTrue( $this->can_buy( $variable ) );
		$this->assertSame( 0, $this->count_cart_errors() );
	}

	/**
	 * A product in the cart can't meet its own requirement, even when it is in the required category.
	 */
	public function test_product_does_not_meet_its_own_requirement() {
		$category = $this->create_category();
		$product  = $this->create_product_requiring_categories( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $category ) );
		$product->set_category_ids( array( $category ) );
		$product->save();

		WC()->cart->add_to_cart( $product->get_id() );
		$this->assertSame( 1, $this->count_cart_errors() );

		WC()->cart->add_to_cart( $this->create_product( array( $category ) )->get_id() );
		$this->assertSame( 0, $this->count_cart_errors() );
	}

	/**
	 * Only paid orders count as a past purchase.
	 *
	 * @testWith ["completed", true]
	 *           ["processing", true]
	 *           ["pending", false]
	 *           ["cancelled", false]
	 *
	 * @param string $status Order status.
	 * @param bool   $counts Whether the order counts.
	 */
	public function test_order_status_decides_ownership( $status, $counts ) {
		$required = $this->create_product();
		$product  = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, array( $required->get_id() ) );
		$customer = $this->create_customer();
		$this->create_order( $required, array( 'customer_id' => $customer ), $status );

		wp_set_current_user( $customer );
		$this->assertSame( $counts, $this->can_buy( $product ) );
	}

	/**
	 * A guest order counts for the customer who later logs in with the same email address.
	 */
	public function test_guest_order_counts_for_customer_with_same_email() {
		$required = $this->create_product();
		$product  = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, array( $required->get_id() ) );
		$customer = $this->create_customer();
		$this->create_order( $required, array( 'billing_email' => get_userdata( $customer )->user_email ) );

		$this->assertFalse( $this->can_buy( $product ), 'Guest' );

		wp_set_current_user( $customer );
		$this->assertTrue( $this->can_buy( $product ), 'Customer' );
	}

	/**
	 * Required products and categories that were deleted for good no longer restrict anything.
	 */
	public function test_deleted_requirements_are_ignored() {
		$deleted    = $this->create_product();
		$required   = $this->create_product();
		$category   = $this->create_category();
		$only       = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $deleted->get_id() ) );
		$both       = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $deleted->get_id(), $required->get_id() ) );
		$categories = $this->create_product_requiring_categories( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $category ) );
		$this->require_all( $both );

		$this->assertFalse( $this->can_buy( $only ) );
		$this->assertFalse( $this->can_buy( $categories ) );

		$deleted->delete( true );
		wp_delete_term( $category, 'product_cat' );

		$this->assertTrue( $this->can_buy( $only ) );
		$this->assertTrue( $this->can_buy( $categories ) );

		$this->assertFalse( $this->can_buy( $both ), 'The remaining product is still required' );
		WC()->cart->add_to_cart( $required->get_id() );
		$this->assertTrue( $this->can_buy( $both ) );
	}

	/**
	 * A required product that shoppers can't see still restricts the purchase, and past orders of it still count.
	 * The notice doesn't show its name or link to people who can't see it. See STRPROD-2154.
	 *
	 * @testWith ["draft"]
	 *           ["private"]
	 *           ["trash"]
	 *
	 * @param string $status Status of the required product.
	 */
	public function test_hidden_required_product( $status ) {
		$required = $this->create_product();
		$required->set_name( 'Secret launch' );
		$required->save();
		$product = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, array( $required->get_id() ) );
		$owner   = $this->create_customer();
		$this->create_order( $required, array( 'customer_id' => $owner ) );

		$this->assertFalse( $this->can_buy( $product ) );
		$this->assertStringContainsString( 'Secret launch', $this->get_last_notice(), 'Published' );

		wp_update_post(
			array(
				'ID'          => $required->get_id(),
				'post_status' => $status,
			)
		);

		$link = esc_url( wc_get_product( $required->get_id() )->get_permalink() );

		foreach ( array( 0, $this->create_customer() ) as $shopper ) {
			wp_set_current_user( $shopper );
			$this->assertFalse( $this->can_buy( $product ) );
			$this->assertStringNotContainsString( 'Secret launch', $this->get_last_notice() );
			$this->assertStringNotContainsString( $link, $this->get_last_notice() );
			$this->assertStringContainsString( 'a required product', $this->get_last_notice() );
		}

		wp_set_current_user( $this->factory->user->create( array( 'role' => 'shop_manager' ) ) );
		$this->assertFalse( $this->can_buy( $product ) );
		$this->assertStringContainsString( 'Secret launch', $this->get_last_notice(), 'Shop manager' );

		wp_set_current_user( $owner );
		$this->assertTrue( $this->can_buy( $product ), 'Owner' );
	}

	/**
	 * The `wc_pd_pre_customer_bought_products` filter replaces the order lookup. `null` keeps it.
	 */
	public function test_pre_customer_bought_products_filter() {
		$required = $this->create_product();
		$product  = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, array( $required->get_id() ) );
		$owner    = $this->create_customer();
		$other    = $this->create_customer();
		$this->create_order( $required, array( 'customer_id' => $owner ) );

		$bought = null;
		$calls  = array();
		add_filter(
			'wc_pd_pre_customer_bought_products',
			function ( ...$args ) use ( &$bought, &$calls ) {
				$calls[] = $args;
				return $bought;
			},
			10,
			4
		);

		$this->assertFalse( $this->can_buy( $product ) );
		$this->assertSame( array(), $calls, 'Not used for guests' );

		wp_set_current_user( $owner );
		$this->assertTrue( $this->can_buy( $product ) );
		$this->assertSame( array( array( null, get_userdata( $owner )->user_email, $owner, array( $required->get_id() ) ) ), $calls );

		$bought = array();
		$this->assertFalse( $this->can_buy( $product ) );

		$bought = array( $required->get_id() );
		wp_set_current_user( $other );
		$this->assertTrue( $this->can_buy( $product ) );
	}

	/**
	 * A product without dependencies is available to everyone, and a rejection by another plugin stays.
	 */
	public function test_result_of_other_validation_is_kept() {
		$product = $this->create_product();

		$this->assertTrue( $this->can_buy( $product ) );
		$this->assertFalse( apply_filters( 'woocommerce_add_to_cart_validation', false, $product->get_id(), 1 ) );
	}

	/**
	 * The cart and checkout blocks use the Store API. It enforces the same rules when a product is added,
	 * and again when the required product was removed afterwards.
	 */
	public function test_store_api_enforces_rules() {
		$required = $this->create_product();
		$product  = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $required->get_id() ) );

		$response = $this->store_api_request( 'POST', 'cart/add-item', array( 'id' => $product->get_id() ) );
		$this->assertSame( 400, $response->get_status() );
		$this->assertStringContainsString( 'is only available in combination with', $response->get_data()['message'] );
		$this->assertTrue( WC()->cart->is_empty() );

		$response     = $this->store_api_request( 'POST', 'cart/add-item', array( 'id' => $required->get_id() ) );
		$required_key = $response->get_data()['items'][0]['key'];
		$response     = $this->store_api_request( 'POST', 'cart/add-item', array( 'id' => $product->get_id() ) );
		$this->assertSame( 201, $response->get_status() );
		$this->assertSame( array(), $response->get_data()['errors'] );

		$response = $this->store_api_request( 'POST', 'cart/remove-item', array( 'key' => $required_key ) );
		$this->assertCount( 1, $response->get_data()['errors'] );

		$response = $this->store_api_request( 'GET', 'cart' );
		$this->assertCount( 1, $response->get_data()['errors'] );
	}

	/**
	 * "Order again" adds a product together with the required product from the same order.
	 *
	 * @testWith ["product_ids"]
	 *           ["category_ids"]
	 *
	 * @param string $selection Whether the rule lists products or categories.
	 */
	public function test_order_again_adds_product_with_its_requirement( $selection ) {
		$category = $this->create_category();
		$required = $this->create_product( array( $category ) );
		$product  = $this->restrict_product( $this->create_product(), WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, $selection, array( 'product_ids' === $selection ? $required->get_id() : $category ) );

		// The restricted product comes first, so the required one can't be in the cart yet.
		$this->order_again( array( $product, $required ) );

		$this->assertSame( array( $product->get_id(), $required->get_id() ), $this->get_product_ids_in_cart() );
		$this->assertSame( 0, $this->count_cart_errors() );
	}

	/**
	 * "Order again" still refuses a product when its required product isn't in the order, or can't be bought any more.
	 */
	public function test_order_again_refuses_product_without_its_requirement() {
		$required = $this->create_product();
		$product  = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $required->get_id() ) );

		$this->order_again( array( $product, $this->create_product() ) );
		$this->assertNotContains( $product->get_id(), $this->get_product_ids_in_cart(), 'Not in the order' );

		$required->set_stock_status( 'outofstock' );
		$required->save();
		$this->order_again( array( $product, $required ) );
		$this->assertSame( array(), $this->get_product_ids_in_cart(), 'Out of stock' );
	}

	/**
	 * "Order again" refuses two restricted products that only have each other to meet their rule.
	 */
	public function test_order_again_refuses_restricted_products_in_child_category() {
		$parent   = $this->create_category();
		$child    = $this->create_child_category( $parent );
		$products = array();

		for ( $i = 0; $i < 2; $i++ ) {
			$products[] = $this->restrict_product( $this->create_product( array( $child ) ), WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, 'category_ids', array( $parent ) );
		}

		$this->order_again( $products );
		$this->assertSame( array(), $this->get_product_ids_in_cart() );
	}

	/**
	 * A past order in the URL counts only for "Order again", not for other requests or other customers.
	 */
	public function test_order_in_url_does_not_replace_requirement() {
		$required = $this->create_product();
		$product  = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $required->get_id() ) );
		$order    = $this->order_again( array( $product, $required ) );

		WC()->cart->empty_cart();
		WC()->cart->add_to_cart( $product->get_id() );
		$_GET['order_again'] = (string) $order->get_id();
		$this->assertFalse( $this->can_buy( $product ), 'Without a nonce' );

		$_GET['_wpnonce'] = wp_create_nonce( 'woocommerce-order_again' );
		$this->assertSame( 1, $this->count_cart_errors(), 'Cart and checkout' );

		wp_set_current_user( $this->create_customer() );
		$_GET['_wpnonce'] = wp_create_nonce( 'woocommerce-order_again' );
		$this->assertFalse( $this->can_buy( $product ), 'Order of another customer' );
	}

	/**
	 * Complete an order as a new customer, then open its "Order again" link.
	 *
	 * @param WC_Product[] $products Products in the order.
	 * @return WC_Order
	 * @throws Exception To stop WooCommerce before it exits.
	 */
	private function order_again( $products ) {
		$customer = $this->create_customer();
		wp_set_current_user( $customer );
		WC()->cart->empty_cart();

		$order = wc_create_order( array( 'customer_id' => $customer ) );
		foreach ( $products as $product ) {
			$order->add_product( $product );
		}
		$order->set_status( 'completed' );
		$order->save();

		$stop = function () {
			throw new Exception( 'Redirect' );
		};
		add_filter( 'wp_redirect', $stop );

		$_GET['order_again'] = (string) $order->get_id();
		$_GET['_wpnonce']    = wp_create_nonce( 'woocommerce-order_again' );

		try {
			( new WC_Cart_Session( WC()->cart ) )->get_cart_from_session();
			$this->fail( 'WooCommerce did not fill the cart.' );
		} catch ( Exception $e ) {
			$this->assertSame( 'Redirect', $e->getMessage() );
		} finally {
			remove_filter( 'wp_redirect', $stop );
			unset( $_GET['order_again'], $_GET['_wpnonce'] );
		}

		return $order;
	}

	/**
	 * Get the products in the cart.
	 *
	 * @return int[]
	 */
	private function get_product_ids_in_cart() {
		return array_values( wp_list_pluck( WC()->cart->get_cart(), 'product_id' ) );
	}

	/**
	 * Send a request to the Store API.
	 *
	 * @param string $method HTTP method.
	 * @param string $route  Route below `/wc/store/v1/`.
	 * @param array  $params Request parameters.
	 * @return WP_REST_Response
	 */
	private function store_api_request( $method, $route, $params = array() ) {
		$request = new WP_REST_Request( $method, '/wc/store/v1/' . $route );
		$request->set_header( 'Nonce', wp_create_nonce( 'wc_store_api' ) );
		$request->set_body_params( $params );

		return rest_do_request( $request );
	}

	/**
	 * Ask whether the product can be added to the cart, the way the add-to-cart form does.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	private function can_buy( $product ) {
		return apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), 1 );
	}

	/**
	 * Run the check that WooCommerce runs on the cart and checkout pages.
	 *
	 * @return int Number of errors.
	 */
	private function count_cart_errors() {
		wc_clear_notices();
		do_action( 'woocommerce_check_cart_items' );

		return wc_notice_count( 'error' );
	}

	/**
	 * Get the text of the latest error notice.
	 *
	 * @return string
	 */
	private function get_last_notice() {
		$notices = wc_get_notices( 'error' );

		return end( $notices )['notice'];
	}

	/**
	 * Create a simple product.
	 *
	 * @param int[] $category_ids Categories of the product.
	 * @return WC_Product
	 */
	private function create_product( $category_ids = array() ) {
		return WC_Helper_Product::create_simple_product( true, array( 'category_ids' => $category_ids ) );
	}

	/**
	 * Create a variable product with two variations.
	 *
	 * @return WC_Product[] The variable product and its variations.
	 */
	private function create_variable_product() {
		$attribute = new WC_Product_Attribute();
		$attribute->set_name( 'Level' );
		$attribute->set_options( array( 'Basic', 'Pro' ) );
		$attribute->set_visible( true );
		$attribute->set_variation( true );

		$variable = new WC_Product_Variable();
		$variable->set_name( 'Course' );
		$variable->set_attributes( array( $attribute ) );
		$variable->save();

		$products = array( $variable );
		foreach ( array( 'Basic', 'Pro' ) as $level ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $variable->get_id() );
			$variation->set_attributes( array( 'level' => $level ) );
			$variation->set_regular_price( 10 );
			$variation->save();
			$products[] = $variation;
		}

		return $products;
	}

	/**
	 * Add a variation to the cart.
	 *
	 * @param WC_Product_Variation $variation Variation.
	 */
	private function add_variation_to_cart( $variation ) {
		$this->assertNotFalse( WC()->cart->add_to_cart( $variation->get_parent_id(), 1, $variation->get_id(), $variation->get_variation_attributes() ) );
	}

	/**
	 * Create a product category.
	 *
	 * @return int
	 */
	private function create_category() {
		return $this->factory->term->create( array( 'taxonomy' => 'product_cat' ) );
	}

	/**
	 * Create a category below another one.
	 *
	 * @param int $parent_id Category ID.
	 * @param int $levels    How many levels below.
	 * @return int
	 */
	private function create_child_category( $parent_id, $levels = 1 ) {
		for ( ; $levels > 0; $levels-- ) {
			$parent_id = $this->factory->term->create(
				array(
					'taxonomy' => 'product_cat',
					'parent'   => $parent_id,
				)
			);
		}

		return $parent_id;
	}

	/**
	 * Create a customer.
	 *
	 * @return int
	 */
	private function create_customer() {
		return $this->factory->user->create( array( 'role' => 'customer' ) );
	}

	/**
	 * Create an order for one product.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $props   Order properties, such as the customer.
	 * @param string     $status  Order status.
	 */
	private function create_order( $product, $props, $status = 'completed' ) {
		$order = wc_create_order();
		$order->set_props( $props );
		$order->add_product( $product );
		$order->set_status( $status );
		$order->save();
	}

	/**
	 * Create a product that depends on categories.
	 *
	 * @param int   $type         Dependency type.
	 * @param int[] $category_ids Required categories.
	 * @return WC_Product
	 */
	private function create_product_requiring_categories( $type, $category_ids ) {
		return $this->restrict_product( $this->create_product(), $type, 'category_ids', $category_ids );
	}

	/**
	 * Save a dependency on a product, the way the plugin stores it.
	 *
	 * @param WC_Product $product   Product to restrict.
	 * @param int        $type      Dependency type.
	 * @param string     $selection Whether the rule lists products or categories.
	 * @param int[]      $ids       Required products or categories.
	 * @return WC_Product
	 */
	private function restrict_product( $product, $type, $selection, $ids ) {
		$product->update_meta_data( '_dependency_type', $type );
		$product->update_meta_data( '_dependency_selection_type', $selection );
		$product->update_meta_data( 'product_ids' === $selection ? '_tied_products' : '_tied_categories', $ids );
		$product->save();

		return $product;
	}

	/**
	 * Create a product with two requirements, each met by one of the other two products.
	 *
	 * @param int    $type      Dependency type.
	 * @param string $selection Whether the rule lists products or categories.
	 * @return WC_Product[] The restricted product and the two products that meet its requirements.
	 */
	private function create_product_with_two_requirements( $type, $selection ) {
		$categories = array( $this->create_category(), $this->create_category() );
		$first      = $this->create_product( array( $categories[0] ) );
		$second     = $this->create_product( array( $categories[1] ) );
		$ids        = 'product_ids' === $selection ? array( $first->get_id(), $second->get_id() ) : $categories;

		return array( $this->restrict_product( $this->create_product(), $type, $selection, $ids ), $first, $second );
	}

	/**
	 * Make one product need all its requirements. Without this filter, one of them is enough.
	 *
	 * @param WC_Product $product Product.
	 */
	private function require_all( $product ) {
		add_filter(
			'wc_pd_dependency_relationship',
			function ( $relationship, $filtered_product ) use ( $product ) {
				return $filtered_product->get_id() === $product->get_id() ? 'and' : $relationship;
			},
			10,
			2
		);
	}
}
