<?php
/**
 * Public API tests.
 *
 * @package WooCommerce Product Dependencies
 */

/**
 * Checks the functions and methods that themes, snippets and other plugins can call.
 *
 * @version x.x.x
 */
class WC_PD_Public_API_Tests extends WC_PD_Test_Case {

	/**
	 * The function, the static method and the global from version 1.0 return the same object, and the type codes match the saved ones.
	 */
	public function test_instance_and_type_codes() {
		$this->assertInstanceOf( WC_Product_Dependencies::class, WC_Product_Dependencies() );
		$this->assertSame( WC_Product_Dependencies(), WC_Product_Dependencies::instance() );
		$this->assertSame( WC_Product_Dependencies(), $GLOBALS['woocommerce_restricted_access'] );
		$this->assertSame(
			array( 1, 2, 3 ),
			array( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP, WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER )
		);
	}

	/**
	 * The check accepts a product ID, a numeric string or an object. Without a dependency it passes, and without a product it returns nothing.
	 */
	public function test_evaluate_dependencies_arguments() {
		$plugin  = WC_Product_Dependencies();
		$free    = WC_Helper_Product::create_simple_product();
		$blocked = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $free->get_id() ) );

		foreach ( array( $blocked, $blocked->get_id(), (string) $blocked->get_id() ) as $item ) {
			$this->assertFalse( $plugin->evaluate_dependencies( $item ) );
		}

		$this->assertTrue( $plugin->evaluate_dependencies( $free ) );
		$this->assertNull( $plugin->evaluate_dependencies( PHP_INT_MAX ) );
	}

	/**
	 * The check from version 1.0 still works, with a deprecation notice.
	 */
	public function test_deprecated_check_still_works() {
		$this->setExpectedDeprecated( 'WC_Product_Dependencies::woo_tied_evaluate_access()' );

		$free    = WC_Helper_Product::create_simple_product();
		$blocked = $this->create_product_requiring_products( WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE, array( $free->get_id() ) );

		$this->assertFalse( WC_Product_Dependencies()->woo_tied_evaluate_access( $blocked->get_id() ) );
		$this->assertTrue( WC_Product_Dependencies()->woo_tied_evaluate_access( $free->get_id() ) );
	}

	/**
	 * The save method for WooCommerce 2.6 and older writes the same values, and clears the same ones.
	 */
	public function test_process_meta_saves_and_clears_settings() {
		$product_id = WC_Helper_Product::create_simple_product()->get_id();
		$post       = get_post( $product_id );

		$_POST = wp_slash(
			array(
				'product_dependencies_dropdown' => 'category_ids',
				'tied_products'                 => array( '12' ),
				'tied_categories'               => array( '56' ),
				'dependency_type'               => '1',
				'dependency_notice'             => 'It\'s <em>closed</em>',
			)
		);
		WC_Product_Dependencies()->process_meta( $product_id, $post );

		$this->assertSame( array( 12 ), get_post_meta( $product_id, '_tied_products', true ) );
		$this->assertSame( array( 56 ), get_post_meta( $product_id, '_tied_categories', true ) );
		$this->assertSame( '1', get_post_meta( $product_id, '_dependency_type', true ) );
		$this->assertSame( 'category_ids', get_post_meta( $product_id, '_dependency_selection_type', true ) );
		$this->assertSame( 'It\'s <em>closed</em>', get_post_meta( $product_id, '_dependency_notice', true ) );

		$_POST = array();
		WC_Product_Dependencies()->process_meta( $product_id, $post );

		$this->assertFalse( metadata_exists( 'post', $product_id, '_tied_products' ) );
		$this->assertFalse( metadata_exists( 'post', $product_id, '_tied_categories' ) );
		$this->assertFalse( metadata_exists( 'post', $product_id, '_dependency_notice' ) );
		$this->assertSame( '1', get_post_meta( $product_id, '_dependency_type', true ) );
	}

	/**
	 * Title lists are empty without items, and leave out categories that no longer exist.
	 */
	public function test_merged_titles_without_items() {
		$category = $this->factory->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Courses',
			)
		);

		$this->assertSame( '', WC_PD_Helpers::merge_product_titles( array(), 'or' ) );
		$this->assertSame( '', WC_PD_Helpers::merge_category_titles( array(), 'or' ) );
		$this->assertSame(
			'&quot;<a href="' . esc_url( get_term_link( $category, 'product_cat' ) ) . '">Courses</a>&quot;',
			WC_PD_Helpers::merge_category_titles( array( PHP_INT_MAX, $category ), 'or' )
		);
	}

	/**
	 * The product title for the settings includes the SKU. A missing product has none.
	 */
	public function test_get_product_title() {
		$product = WC_Helper_Product::create_simple_product(
			true,
			array(
				'name' => 'Membership',
				'sku'  => 'member-1',
			)
		);

		$this->assertSame( 'Membership (member-1)', WC_PD_Helpers::get_product_title( $product ) );
		$this->assertSame( 'Membership (member-1)', WC_PD_Helpers::get_product_title( $product->get_id() ) );
		$this->assertFalse( WC_PD_Helpers::get_product_title( PHP_INT_MAX ) );
	}

	/**
	 * Formatted titles, by the parts they are given.
	 *
	 * @testWith ["Shirt", "Shirt", "", "", false]
	 *           ["sku &ndash; Shirt", "Shirt", "sku", "", false]
	 *           ["Shirt (sku)", "Shirt", "sku", "", true]
	 *           ["Shirt &ndash; Blue", "Shirt", "", "Blue", false]
	 *           ["Shirt (Blue)", "Shirt", "", "Blue", true]
	 *           ["sku &ndash; Shirt &ndash; Blue", "Shirt", "sku", "Blue", false]
	 *           ["Shirt &ndash; Blue (sku)", "Shirt", "sku", "Blue", true]
	 *
	 * @param string $expected   Formatted title.
	 * @param string $title      Product title.
	 * @param string $identifier SKU or ID.
	 * @param string $meta       Variation attributes.
	 * @param bool   $paren      Whether to use parentheses.
	 */
	public function test_format_product_title( $expected, $title, $identifier, $meta, $paren ) {
		$this->assertSame( $expected, WC_PD_Helpers::format_product_title( $title, $identifier, $meta, $paren ) );
	}

	/**
	 * The WooCommerce version checks compare with the running version.
	 */
	public function test_wc_version_checks() {
		$this->assertTrue( WC_PD_Core_Compatibility::is_wc_version_gte_8_2() );
		$this->assertTrue( WC_PD_Core_Compatibility::is_wc_version_gt( '8.1' ) );
		$this->assertFalse( WC_PD_Core_Compatibility::is_wc_version_gt( WC_VERSION ) );
	}
}
