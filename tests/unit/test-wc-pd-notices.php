<?php
/**
 * Notice tests.
 *
 * @package WooCommerce Product Dependencies
 */

/**
 * Checks the exact notice that a shopper gets when a product is blocked.
 *
 * @version x.x.x
 */
class WC_PD_Notices_Tests extends WC_PD_Test_Case {

	/**
	 * Every default notice, for each dependency type, requirement and kind of shopper.
	 *
	 * @return array
	 */
	public function default_notices() {
		// How the notice names the requirement, what to add to the cart, and what may have been bought before.
		$requirements = array(
			'one product'    => array( 'product_ids', 1, 'or', '{A}', '{A}', '{A}' ),
			'any product'    => array( 'product_ids', 2, 'or', '{A} or {B}', 'a required product', 'a required product' ),
			'all products'   => array( 'product_ids', 2, 'and', '{A} and {B}', 'all required products', 'these products' ),
			'three products' => array( 'product_ids', 3, 'or', '{A}, {B} or {C}', 'a required product', 'a required product' ),
			'one category'   => array( 'category_ids', 1, 'or', 'a product from the {A} category', 'a product from the {A} category', 'a product from the {A} category' ),
			'any category'   => array( 'category_ids', 2, 'or', 'a product from the {A} or {B} category', 'a qualifying product', 'a qualifying product' ),
			'all categories' => array( 'category_ids', 2, 'and', 'one or more products from the {A} and {B} categories', 'one or more products from all required categories', 'one or more products from all required categories' ),
		);

		$messages = array(
			'ownership, guest'    => array( 1, false, 'Access to &quot;Advanced Course&quot; is restricted to customers who have previously purchased %1$s. Please <a href="{login}">log in</a> to validate ownership and try again.' ),
			'ownership, customer' => array( 1, true, 'Access to &quot;Advanced Course&quot; is restricted to customers who have previously purchased %1$s.' ),
			'purchase, guest'     => array( 2, false, '&quot;Advanced Course&quot; is only available in combination with %1$s. To purchase this product, please add %2$s to your cart.' ),
			'purchase, customer'  => array( 2, true, '&quot;Advanced Course&quot; is only available in combination with %1$s. To purchase this product, please add %2$s to your cart.' ),
			'either, guest'       => array( 3, false, '&quot;Advanced Course&quot; requires purchasing %1$s. If you have previously purchased %3$s, please <a href="{login}">log in</a> to verify ownership and try again. Alternatively, get access to &quot;Advanced Course&quot; now by adding %2$s to your cart.' ),
			'either, customer'    => array( 3, true, '&quot;Advanced Course&quot; requires purchasing %1$s. To get access to this product now, please add %2$s to your cart.' ),
		);

		$cases = array();
		foreach ( $messages as $message_name => list( $type, $logged_in, $message ) ) {
			foreach ( $requirements as $requirement_name => list( $selection_type, $count, $relationship, $required, $action, $owned ) ) {
				$cases[ "$message_name, $requirement_name" ] = array( $type, $logged_in, $selection_type, $count, $relationship, sprintf( $message, $required, $action, $owned ) );
			}
		}

		return $cases;
	}

	/**
	 * The default notice names the product, the requirement and what to do next.
	 *
	 * @dataProvider default_notices
	 *
	 * @param int    $type           Dependency type.
	 * @param bool   $logged_in      Whether the shopper is logged in.
	 * @param string $selection_type Either `product_ids` or `category_ids`.
	 * @param int    $count          Number of required products or categories.
	 * @param string $relationship   Either `or` or `and`.
	 * @param string $expected       Notice with placeholders for the links.
	 */
	public function test_default_notice( $type, $logged_in, $selection_type, $count, $relationship, $expected ) {
		$ids          = array();
		$replacements = array( '{login}' => wp_login_url() );

		foreach ( array_slice( array( 'A', 'B', 'C' ), 0, $count ) as $letter ) {
			if ( 'product_ids' === $selection_type ) {
				$id  = $this->create_product( "Item $letter" )->get_id();
				$url = get_permalink( $id );
			} else {
				$id  = $this->factory->term->create(
					array(
						'taxonomy' => 'product_cat',
						'name'     => "Item $letter",
					)
				);
				$url = get_term_link( $id, 'product_cat' );
			}

			$ids[] = $id;

			$replacements[ '{' . $letter . '}' ] = '&quot;<a href="' . esc_url( $url ) . '">Item ' . $letter . '</a>&quot;';
		}

		if ( 'and' === $relationship ) {
			$this->require_all();
		}
		if ( $logged_in ) {
			wp_set_current_user( $this->factory->user->create( array( 'role' => 'customer' ) ) );
		}

		$product = $this->create_dependent_product( $type, $selection_type, $ids );

		$this->assertSame( array( strtr( $expected, $replacements ) ), $this->get_blocked_notices( $product ) );
	}

	/**
	 * A customer who already bought some of the required products is told which ones are left.
	 */
	public function test_notice_names_products_already_purchased() {
		$bought  = $this->create_product( 'Item A' );
		$missing = $this->create_product( 'Item B' );
		$product = $this->create_dependent_product( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER, 'product_ids', array( $bought->get_id(), $missing->get_id() ) );
		$user    = $this->factory->user->create( array( 'role' => 'customer' ) );

		$order = wc_create_order( array( 'customer_id' => $user ) );
		$order->add_product( $bought );
		$order->set_status( 'completed' );
		$order->save();

		wp_set_current_user( $user );
		$this->require_all();

		$a = '&quot;<a href="' . esc_url( get_permalink( $bought->get_id() ) ) . '">Item A</a>&quot;';
		$b = '&quot;<a href="' . esc_url( get_permalink( $missing->get_id() ) ) . '">Item B</a>&quot;';

		$this->assertSame(
			array( "&quot;Advanced Course&quot; requires purchasing $a and $b. Please add $b to your cart and try again (you have already purchased $a)." ),
			$this->get_blocked_notices( $product )
		);
	}

	/**
	 * A customer who already bought from some of the required categories is told which ones are left.
	 *
	 * @testWith [1, 2, "a product from the %1$s category", "one or more products from the %2$s category"]
	 *           [2, 4, "some products from the %1$s and %2$s categories", "one or more products from the %3$s and %4$s categories"]
	 *
	 * @param int    $bought Number of categories the customer bought from.
	 * @param int    $count  Number of required categories.
	 * @param string $owned  How the notice names the categories the customer bought from.
	 * @param string $action How the notice names the other categories.
	 */
	public function test_notice_names_categories_already_purchased( $bought, $count, $owned, $action ) {
		$ids   = array();
		$links = array();
		$user  = $this->factory->user->create( array( 'role' => 'customer' ) );
		$order = wc_create_order( array( 'customer_id' => $user ) );

		foreach ( array_slice( array( 'A', 'B', 'C', 'D' ), 0, $count ) as $index => $letter ) {
			$ids[]   = $this->factory->term->create(
				array(
					'taxonomy' => 'product_cat',
					'name'     => "Item $letter",
				)
			);
			$links[] = '&quot;<a href="' . esc_url( get_term_link( $ids[ $index ], 'product_cat' ) ) . '">Item ' . $letter . '</a>&quot;';

			if ( $index < $bought ) {
				$order->add_product( WC_Helper_Product::create_simple_product( true, array( 'category_ids' => array( $ids[ $index ] ) ) ) );
			}
		}

		$order->set_status( 'completed' );
		$order->save();

		$product = $this->create_dependent_product( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER, 'category_ids', $ids );
		wp_set_current_user( $user );
		$this->require_all();

		$notices = $this->get_blocked_notices( $product );
		$this->assertCount( 1, $notices );
		$this->assertStringEndsWith( vsprintf( ". Please add $action to your cart and try again (you have already purchased $owned).", $links ), $notices[0] );
	}

	/**
	 * A required product that is hidden from the catalog is named without a link.
	 */
	public function test_hidden_required_product_has_no_link() {
		$hidden = $this->create_product( 'Item A' );
		$hidden->set_catalog_visibility( 'hidden' );
		$hidden->save();

		$product = $this->create_dependent_product( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, 'product_ids', array( $hidden->get_id() ) );

		$this->assertSame(
			array( '&quot;Advanced Course&quot; is only available in combination with &quot;Item A&quot;. To purchase this product, please add &quot;Item A&quot; to your cart.' ),
			$this->get_blocked_notices( $product )
		);
	}

	/**
	 * Product and category names, and a custom notice from an import, can't add scripts to the page. Safe HTML in them still shows.
	 */
	public function test_printed_notice_has_no_scripts() {
		global $wpdb;

		$category = $this->factory->term->create( array( 'taxonomy' => 'product_cat' ) );
		$unsafe   = '<em>Item</em><img src=x onerror="alert(1)"><script>alert(1)</script>';
		$wpdb->update( $wpdb->terms, array( 'name' => $unsafe ), array( 'term_id' => $category ) );
		clean_term_cache( $category, 'product_cat' );

		$by_product  = $this->create_dependent_product( 2, 'product_ids', array( $this->create_product( $unsafe )->get_id() ) );
		$by_category = $this->create_dependent_product( 2, 'category_ids', array( $category ) );
		$custom      = $this->create_dependent_product( 2, 'category_ids', array( $category ) );
		$custom->update_meta_data( '_dependency_notice', $unsafe );
		$custom->save();
		$by_category->set_name( $unsafe );
		$by_category->save();

		foreach ( array( $by_product, $by_category, $custom ) as $product ) {
			wc_clear_notices();
			$this->get_blocked_notices( $product );
			$html = wc_print_notices( true );

			$this->assertStringContainsString( '<em>Item</em>', $html );
			$this->assertStringNotContainsString( '<script', $html );
			$this->assertStringNotContainsString( 'onerror', $html );
		}
	}

	/**
	 * A custom notice replaces the default for every dependency type and keeps its HTML.
	 *
	 * @testWith [1]
	 *           [2]
	 *           [3]
	 *
	 * @param int $type Dependency type.
	 */
	public function test_custom_notice_replaces_default( $type ) {
		$notice  = 'Get a <a href="https://example.com/join">membership</a> & <strong>try again</strong>.';
		$product = $this->create_dependent_product( $type, 'product_ids', array( $this->create_product( 'Item A' )->get_id() ) );
		$product->update_meta_data( '_dependency_notice', $notice );
		$product->save();

		$this->assertSame( array( $notice ), $this->get_blocked_notices( $product ) );
	}

	/**
	 * The relationship filter gets the default and the product that has the dependency.
	 */
	public function test_relationship_filter_arguments() {
		$calls = array();
		add_filter(
			'wc_pd_dependency_relationship',
			function ( $relationship, $product ) use ( &$calls ) {
				$calls[] = array( $relationship, $product->get_id() );
				return $relationship;
			},
			10,
			2
		);

		$product = $this->create_dependent_product( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, 'product_ids', array( $this->create_product( 'Item A' )->get_id() ) );
		$this->get_blocked_notices( $product );

		$this->assertSame( array( array( 'or', $product->get_id() ) ), $calls );
	}

	/**
	 * Require all products or categories instead of one.
	 */
	private function require_all() {
		add_filter(
			'wc_pd_dependency_relationship',
			function () {
				return 'and';
			}
		);
	}

	/**
	 * Create a published product.
	 *
	 * @param string $name Product name.
	 * @return WC_Product
	 */
	private function create_product( $name ) {
		return WC_Helper_Product::create_simple_product( true, array( 'name' => $name ) );
	}

	/**
	 * Right-to-left languages keep the order of the required products and categories. The browser lays out the text.
	 *
	 * @testWith ["product_ids"]
	 *           ["category_ids"]
	 *
	 * @param string $selection_type Either `product_ids` or `category_ids`.
	 */
	public function test_requirements_keep_their_order_in_rtl_languages( $selection_type ) {
		global $wp_locale;

		$ids = array();
		foreach ( array( 'Item A', 'Item B', 'Item C' ) as $name ) {
			$ids[] = 'product_ids' === $selection_type ? $this->create_product( $name )->get_id() : $this->factory->term->create(
				array(
					'taxonomy' => 'product_cat',
					'name'     => $name,
				)
			);
		}
		$product   = $this->create_dependent_product( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, $selection_type, $ids );
		$direction = $wp_locale->text_direction;

		$wp_locale->text_direction = 'rtl';
		try {
			$this->assertTrue( is_rtl() );
			$notices = $this->get_blocked_notices( $product );
		} finally {
			$wp_locale->text_direction = $direction;
		}

		$this->assertStringContainsString( '&quot;Item A&quot;, &quot;Item B&quot; or &quot;Item C&quot;', wp_strip_all_tags( $notices[0] ) );
	}

	/**
	 * Create the product that is blocked.
	 *
	 * @param int    $type           Dependency type.
	 * @param string $selection_type Either `product_ids` or `category_ids`.
	 * @param int[]  $ids            Required product or category IDs.
	 * @return WC_Product
	 */
	private function create_dependent_product( $type, $selection_type, $ids ) {
		$product = $this->create_product( 'Advanced Course' );
		$product->update_meta_data( '_dependency_type', $type );
		$product->update_meta_data( '_dependency_selection_type', $selection_type );
		$product->update_meta_data( 'product_ids' === $selection_type ? '_tied_products' : '_tied_categories', $ids );
		$product->save();

		return $product;
	}

	/**
	 * Check that the product can't be added to the cart.
	 *
	 * @param WC_Product $product Product.
	 * @return string[] Error notices.
	 */
	private function get_blocked_notices( $product ) {
		$this->assertFalse( apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), 1 ) );

		return wp_list_pluck( wc_get_notices( 'error' ), 'notice' );
	}
}
