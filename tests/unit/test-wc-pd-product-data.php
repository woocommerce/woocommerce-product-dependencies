<?php
/**
 * Product data tests.
 *
 * @package WooCommerce Product Dependencies
 */

/**
 * Checks the Dependencies tab, and the product meta that it reads and writes.
 *
 * @version x.x.x
 */
class WC_PD_Product_Data_Tests extends WC_PD_Test_Case {

	/**
	 * Open the product screen, where the plugin adds its admin hooks.
	 */
	public function setUp(): void {
		parent::setUp();
		require_once WC()->plugin_path() . '/includes/admin/wc-meta-box-functions.php';
		require_once WC()->plugin_path() . '/includes/admin/meta-boxes/class-wc-meta-box-product-data.php';
		set_current_screen( 'product' );
		WC_Product_Dependencies()->plugins_loaded();
	}

	/**
	 * Clear the product that WooCommerce keeps in a global while it shows the product screen.
	 */
	public function tearDown(): void {
		unset( $GLOBALS['product_object'] );
		parent::tearDown();
	}

	/**
	 * Every setting is saved in its own meta key: IDs as integers, the type as a string, and the notice with safe HTML only.
	 */
	public function test_saves_settings() {
		$product = WC_Helper_Product::create_simple_product();

		$this->save_settings(
			$product,
			array(
				'product_dependencies_dropdown' => 'category_ids',
				'tied_products'                 => array( '12', '34' ),
				'tied_categories'               => array( '56' ),
				'dependency_type'               => '1',
				'dependency_notice'             => 'Buy "O\'Reilly" <a href="https://example.com/a" onclick="alert(1)">here</a>',
			)
		);

		$this->assertSame(
			array(
				'_dependency_notice'         => 'Buy "O\'Reilly" <a href="https://example.com/a">here</a>',
				'_dependency_selection_type' => 'category_ids',
				'_dependency_type'           => '1',
				'_tied_categories'           => 'a:1:{i:0;i:56;}',
				'_tied_products'             => 'a:2:{i:0;i:12;i:1;i:34;}',
			),
			$this->get_meta_rows( $product )
		);
	}

	/**
	 * Saving again replaces the old values instead of adding rows.
	 */
	public function test_saving_again_replaces_settings() {
		$product = $this->create_product_with_meta_rows( $this->get_2_0_3_rows( array( 12 ), array( 56 ) ) );

		$this->save_settings(
			$product,
			array(
				'product_dependencies_dropdown' => 'category_ids',
				'tied_products'                 => array( '34' ),
				'tied_categories'               => array( '78', '90' ),
				'dependency_type'               => '3',
				'dependency_notice'             => 'New notice',
			)
		);

		$this->assertSame(
			array(
				'_dependency_notice'         => 'New notice',
				'_dependency_selection_type' => 'category_ids',
				'_dependency_type'           => '3',
				'_tied_categories'           => 'a:2:{i:0;i:78;i:1;i:90;}',
				'_tied_products'             => 'a:1:{i:0;i:34;}',
			),
			$this->get_meta_rows( $product )
		);
	}

	/**
	 * Clearing every field removes the lists and the notice. The two dropdowns always send a value, so theirs stay.
	 */
	public function test_clearing_settings_removes_the_dependency() {
		$product = $this->create_product_with_meta_rows( $this->get_2_0_3_rows( array( WC_Helper_Product::create_simple_product()->get_id() ), array( 56 ) ) );
		$this->assertFalse( WC_Product_Dependencies()->evaluate_dependencies( $product->get_id() ) );

		$this->save_settings(
			$product,
			array(
				'product_dependencies_dropdown' => 'product_ids',
				'dependency_type'               => '2',
				'dependency_notice'             => '',
			)
		);

		$this->assertSame(
			array(
				'_dependency_selection_type' => 'product_ids',
				'_dependency_type'           => '2',
			),
			$this->get_meta_rows( $product )
		);
		$this->assertTrue( WC_Product_Dependencies()->evaluate_dependencies( $product->get_id() ) );
	}

	/**
	 * Product IDs sent as comma-separated text, as older WooCommerce search fields did, are saved as a list.
	 */
	public function test_saves_comma_separated_product_ids() {
		$product = WC_Helper_Product::create_simple_product();

		$this->save_settings( $product, array( 'tied_products' => '12,34,' ) );

		$this->assertSame( array( '_tied_products' => 'a:2:{i:0;i:12;i:1;i:34;}' ), $this->get_meta_rows( $product ) );
	}

	/**
	 * A product saved by 2.0.3 shows its settings, still blocks the cart, and keeps the same rows when it is saved unchanged.
	 */
	public function test_product_saved_by_2_0_3_survives_an_unchanged_save() {
		$product_ids  = array( WC_Helper_Product::create_simple_product()->get_id(), WC_Helper_Product::create_variation_product()->get_children()[0] );
		$category_ids = array( $this->create_category( 'Courses' ), $this->create_category( 'Events' ) );
		$rows         = $this->get_2_0_3_rows( $product_ids, $category_ids );
		$product      = $this->create_product_with_meta_rows( $rows );
		$form         = $this->get_form_values( $product );

		$this->assertSame(
			array(
				'product_dependencies_dropdown' => 'product_ids',
				'tied_products'                 => array_map( 'strval', $product_ids ),
				'tied_categories'               => array_map( 'strval', $category_ids ),
				'dependency_type'               => '2',
				'dependency_notice'             => 'Get the <strong>"Membership"</strong> first &amp; come back',
			),
			$form
		);

		$this->save_settings( $product, $form );

		$this->assertSame( $rows, $this->get_meta_rows( $product ) );
		$this->assertFalse( WC_Product_Dependencies()->evaluate_dependencies( $product->get_id() ) );
		$this->assertSame( 'Get the <strong>"Membership"</strong> first &amp; come back', wc_get_notices( 'error' )[0]['notice'] );
	}

	/**
	 * Version 1.0 saved product IDs as strings and had no other setting than the type. Such products still work.
	 */
	public function test_product_saved_by_1_0_still_works() {
		$required = WC_Helper_Product::create_simple_product();
		$product  = $this->create_product_with_meta_rows(
			array(
				'_dependency_type' => '2',
				'_tied_products'   => serialize( array( (string) $required->get_id() ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- The stored format is under test.
			)
		);

		$this->assertFalse( WC_Product_Dependencies()->evaluate_dependencies( $product->get_id() ) );

		WC()->cart->add_to_cart( $required->get_id() );

		$this->assertTrue( WC_Product_Dependencies()->evaluate_dependencies( $product->get_id() ) );
		$this->assertSame( 'product_ids', $this->get_form_values( $product )['product_dependencies_dropdown'] );
	}

	/**
	 * Missing or invalid values, and what the plugin uses instead.
	 *
	 * @return array
	 */
	public function fallbacks() {
		return array(
			'missing'                => array( array(), array( array(), array(), 'product_ids', 3, '' ) ),
			'empty'                  => array(
				array(
					'_tied_products'             => '',
					'_tied_categories'           => '',
					'_dependency_selection_type' => '',
					'_dependency_type'           => '',
					'_dependency_notice'         => '',
				),
				array( array(), array(), 'product_ids', 3, '' ),
			),
			'unknown type'           => array( array( '_dependency_type' => '4' ), array( array(), array(), 'product_ids', 3, '' ) ),
			'text as type'           => array( array( '_dependency_type' => 'purchase' ), array( array(), array(), 'product_ids', 3, '' ) ),
			'unknown selection type' => array( array( '_dependency_selection_type' => 'tags' ), array( array(), array(), 'product_ids', 3, '' ) ),
			'one ID as text'         => array(
				array(
					'_tied_products'   => '12',
					'_tied_categories' => '56',
				),
				array( array( 12 ), array( 56 ), 'product_ids', 3, '' ),
			),
			'IDs as text'            => array(
				array(
					'_tied_products'   => '12, 34,12',
					'_tied_categories' => '56,78',
				),
				array( array( 12, 34 ), array( 56, 78 ), 'product_ids', 3, '' ),
			),
			'text without IDs'       => array(
				array(
					'_tied_products'   => 'none',
					'_tied_categories' => 'none',
				),
				array( array(), array(), 'product_ids', 3, '' ),
			),
			'objects'                => array(
				array(
					'_tied_products'     => 'O:8:"stdClass":0:{}',
					'_tied_categories'   => 'O:8:"stdClass":0:{}',
					'_dependency_notice' => 'O:8:"stdClass":0:{}',
				),
				array( array(), array(), 'product_ids', 3, '' ),
			),
			'lists with bad items'   => array(
				array(
					'_tied_products'   => 'a:3:{i:0;O:8:"stdClass":0:{}i:1;i:12;i:2;a:1:{i:0;i:34;}}',
					'_tied_categories' => 'a:3:{i:0;O:8:"stdClass":0:{}i:1;i:56;i:2;a:1:{i:0;i:78;}}',
				),
				array( array( 1 => 12 ), array( 1 => 56 ), 'product_ids', 3, '' ),
			),
			'lists instead of text'  => array(
				array(
					'_dependency_selection_type' => 'a:1:{i:0;s:12:"category_ids";}',
					'_dependency_notice'         => 'a:1:{i:0;s:6:"Notice";}',
				),
				array( array(), array(), 'product_ids', 3, '' ),
			),
			'repeated IDs'           => array(
				array(
					'_tied_products'   => 'a:3:{i:0;i:12;i:1;i:12;i:2;i:34;}',
					'_tied_categories' => 'a:2:{i:0;i:56;i:1;i:56;}',
				),
				array(
					array(
						0 => 12,
						2 => 34,
					),
					array( 56 ),
					'product_ids',
					3,
					'',
				),
			),
		);
	}

	/**
	 * Missing or invalid meta falls back to the defaults.
	 *
	 * @dataProvider fallbacks
	 *
	 * @param array $rows     Meta rows.
	 * @param array $expected Product IDs, category IDs, selection type, dependency type and notice.
	 */
	public function test_missing_or_invalid_meta_falls_back( $rows, $expected ) {
		$product = $this->create_product_with_meta_rows( $rows );
		$plugin  = WC_Product_Dependencies();

		$this->assertSame(
			$expected,
			array(
				$plugin->get_tied_product_ids( $product ),
				$plugin->get_tied_category_ids( $product ),
				$plugin->get_dependency_selection_type( $product ),
				$plugin->get_dependency_type( $product ),
				$plugin->get_dependency_notice( $product ),
			)
		);
	}

	/**
	 * A single ID saved as text, such as by an import, still blocks the cart and shows in the settings.
	 *
	 * @testWith ["product_ids"]
	 *           ["category_ids"]
	 *
	 * @param string $selection_type Either `product_ids` or `category_ids`.
	 */
	public function test_id_saved_as_text_still_restricts( $selection_type ) {
		$category = $this->create_category( 'Courses' );
		$required = WC_Helper_Product::create_simple_product( true, array( 'category_ids' => array( $category ) ) );
		$product  = $this->create_product_with_meta_rows(
			array(
				'_dependency_type'           => '2',
				'_dependency_selection_type' => $selection_type,
				'_tied_products'             => (string) $required->get_id(),
				'_tied_categories'           => (string) $category,
			)
		);
		$form     = $this->get_form_values( $product );

		$this->assertSame( array( (string) $required->get_id() ), $form['tied_products'] );
		$this->assertSame( array( (string) $category ), $form['tied_categories'] );
		$this->assertFalse( WC_Product_Dependencies()->evaluate_dependencies( $product->get_id() ) );

		WC()->cart->add_to_cart( $required->get_id() );

		$this->assertTrue( WC_Product_Dependencies()->evaluate_dependencies( $product->get_id() ) );
	}

	/**
	 * An ID with leading zeros in the list matches the product in the cart.
	 */
	public function test_id_with_leading_zeros_matches_cart() {
		$required = WC_Helper_Product::create_simple_product();
		$product  = $this->create_product_with_meta_rows(
			array(
				'_dependency_type' => '2',
				'_tied_products'   => serialize( array( '00' . $required->get_id() ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
			)
		);

		$this->assertFalse( WC_Product_Dependencies()->evaluate_dependencies( $product->get_id() ) );

		WC()->cart->add_to_cart( $required->get_id() );

		$this->assertTrue( WC_Product_Dependencies()->evaluate_dependencies( $product->get_id() ) );
	}

	/**
	 * Text without any ID names no requirement, so the product isn't restricted, the same as when every required product is deleted.
	 */
	public function test_text_without_ids_does_not_restrict() {
		$product = $this->create_product_with_meta_rows(
			array(
				'_dependency_type' => '2',
				'_tied_products'   => 'none',
			)
		);

		$this->assertTrue( WC_Product_Dependencies()->evaluate_dependencies( $product->get_id() ) );
		$this->assertSame( array(), $this->get_form_values( $product )['tied_products'] );
	}

	/**
	 * Unknown values for the two dropdowns aren't saved, and the earlier ones stay.
	 */
	public function test_ignores_unknown_dropdown_values() {
		$product = $this->create_product_with_meta_rows(
			array(
				'_dependency_selection_type' => 'category_ids',
				'_dependency_type'           => '1',
			)
		);

		foreach ( array( array( '4', 'tags' ), array( '1abc', '<b>' ), array( array( '2' ), array( 'product_ids' ) ) ) as list( $type, $selection_type ) ) {
			$this->save_settings(
				$product,
				array(
					'dependency_type'               => $type,
					'product_dependencies_dropdown' => $selection_type,
				)
			);

			$this->assertSame(
				array(
					'_dependency_selection_type' => 'category_ids',
					'_dependency_type'           => '1',
				),
				$this->get_meta_rows( $product )
			);
		}
	}

	/**
	 * Product and category names can't add markup to the panel. Variations show their attributes, without the HTML around them.
	 */
	public function test_panel_escapes_names() {
		global $wpdb;

		$category = $this->create_category( 'Courses' );
		$wpdb->update( $wpdb->terms, array( 'name' => 'Tom &amp; Jerry</option></select><script>alert(1)</script>' ), array( 'term_id' => $category ) );
		$required  = WC_Helper_Product::create_simple_product( true, array( 'name' => 'Kids &amp; <em>Teens</em></option></select><script>alert(1)</script>' ) );
		$variation = wc_get_product( WC_Helper_Product::create_variation_product()->get_children()[0] );
		$product   = $this->create_product_with_meta_rows( $this->get_2_0_3_rows( array( $required->get_id(), $variation->get_id() ), array( $category ) ) );
		$html      = $this->get_panel_html( $product );

		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( '>Kids &amp; Teens', $html );
		$this->assertStringContainsString( '>' . esc_html( wp_strip_all_tags( $variation->get_formatted_name() ) ) . '</option>', $html );
		$this->assertStringNotContainsString( '&lt;span', $html );
		$this->assertStringContainsString( '>Tom &amp; Jerry&lt;/option&gt;', $html );
	}

	/**
	 * Every field in the panel has its own label.
	 */
	public function test_panel_labels_every_field() {
		$dom = new DOMDocument();
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $this->get_panel_html( WC_Helper_Product::create_simple_product() ), LIBXML_NOERROR );
		$xpath  = new DOMXPath( $dom );
		$labels = array();

		foreach ( $xpath->query( '//select | //textarea' ) as $field ) {
			$id            = $field->getAttribute( 'id' );
			$labels[ $id ] = trim( $xpath->evaluate( "string(//label[@for='$id'])" ) );
		}

		$this->assertSame(
			array(
				'product_dependencies_dropdown' => 'Product dependencies',
				'tied_products'                 => 'Required products',
				'tied_categories'               => 'Required categories',
				'dependency_type'               => 'Dependency type',
				'dependency_notice'             => 'Custom notice',
			),
			$labels
		);
		$this->assertSame( 5, $xpath->query( '//label' )->length );
	}

	/**
	 * The panel leaves out required products that no longer exist, so the next save drops them.
	 */
	public function test_panel_leaves_out_deleted_products() {
		$deleted = WC_Helper_Product::create_simple_product();
		$product = $this->create_product_with_meta_rows( $this->get_2_0_3_rows( array( $deleted->get_id() ), array( 56 ) ) );
		$deleted->delete( true );

		$this->assertSame( array(), $this->get_form_values( $product )['tied_products'] );
	}

	/**
	 * The tab points to the panel and shows for the product types that the plugin supports.
	 */
	public function test_adds_the_tab() {
		$tabs = apply_filters( 'woocommerce_product_data_tabs', array() );

		$this->assertSame( 'Dependencies', $tabs['dependencies']['label'] );
		$this->assertSame( 'tied_products_data', $tabs['dependencies']['target'] );
		$this->assertSame(
			array( 'show_if_simple', 'show_if_variable', 'show_if_bundle', 'show_if_composite', 'linked_product_options', 'show_if_booking', 'show_if_phive_booking' ),
			$tabs['dependencies']['class']
		);
	}

	/**
	 * The admin script loads on the product screen only.
	 */
	public function test_loads_the_admin_script_on_the_product_screen_only() {
		$this->assertSame( 10, has_action( 'admin_enqueue_scripts', array( WC_Product_Dependencies(), 'dependencies_admin_scripts' ) ) );

		set_current_screen( 'edit-product' );
		WC_Product_Dependencies()->dependencies_admin_scripts();
		$this->assertFalse( wp_script_is( 'wc-pd-writepanels' ) );

		set_current_screen( 'product' );
		WC_Product_Dependencies()->dependencies_admin_scripts();
		$this->assertTrue( wp_script_is( 'wc-pd-writepanels' ) );

		wp_deregister_script( 'wc-pd-writepanels' );
		wp_dequeue_script( 'wc-pd-writepanels' );
	}

	/**
	 * The rows that 2.0.3 saves for a purchase dependency.
	 *
	 * @param int[] $product_ids  Required product IDs.
	 * @param int[] $category_ids Required category IDs.
	 * @return array
	 */
	private function get_2_0_3_rows( $product_ids, $category_ids ) {
		return array(
			'_dependency_notice'         => 'Get the <strong>"Membership"</strong> first &amp; come back',
			'_dependency_selection_type' => 'product_ids',
			'_dependency_type'           => '2',
			'_tied_categories'           => serialize( $category_ids ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- The stored format is under test.
			'_tied_products'             => serialize( $product_ids ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- The stored format is under test.
		);
	}

	/**
	 * Create a product and write its plugin meta straight to the database.
	 *
	 * @param array $rows Stored values by meta key.
	 * @return WC_Product
	 */
	private function create_product_with_meta_rows( $rows ) {
		global $wpdb;

		$product_id = WC_Helper_Product::create_simple_product()->get_id();

		foreach ( $rows as $key => $value ) {
			$wpdb->insert(
				$wpdb->postmeta,
				array(
					'post_id'    => $product_id,
					'meta_key'   => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value' => $value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
		}

		wp_cache_flush();

		return wc_get_product( $product_id );
	}

	/**
	 * Read the plugin's meta straight from the database. A key with more than one row fails the test.
	 *
	 * @param WC_Product $product Product.
	 * @return array Stored values by meta key.
	 */
	private function get_meta_rows( $product ) {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND ( meta_key LIKE %s OR meta_key LIKE %s ) ORDER BY meta_key",
				$product->get_id(),
				$wpdb->esc_like( '_dependency_' ) . '%',
				$wpdb->esc_like( '_tied_' ) . '%'
			)
		);

		$values = wp_list_pluck( $rows, 'meta_value', 'meta_key' );
		$this->assertCount( count( $rows ), $values );

		return $values;
	}

	/**
	 * Save the product screen the way WooCommerce does.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $fields  Form values, without slashes.
	 */
	private function save_settings( $product, $fields ) {
		$_POST = wp_slash( $fields );
		WC_Meta_Box_Product_Data::save( $product->get_id(), get_post( $product->get_id() ) );
		$_POST = array();
	}

	/**
	 * Show the panel.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private function get_panel_html( $product ) {
		$GLOBALS['post']           = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['product_object'] = wc_get_product( $product->get_id() );

		ob_start();
		do_action( 'woocommerce_product_data_panels' );
		return ob_get_clean();
	}

	/**
	 * Show the panel and read the values that the browser would send.
	 *
	 * @param WC_Product $product Product.
	 * @return array
	 */
	private function get_form_values( $product ) {
		$dom = new DOMDocument();
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $this->get_panel_html( $product ), LIBXML_NOERROR );
		$xpath  = new DOMXPath( $dom );
		$values = array();

		foreach ( array( 'product_dependencies_dropdown', 'tied_products[]', 'tied_categories[]', 'dependency_type' ) as $name ) {
			$selected = array();
			$this->assertSame( '[]' === substr( $name, -2 ) ? 1 : 0, $xpath->query( "//select[@name='$name'][@multiple]" )->length, "Whether $name takes several values." );
			foreach ( $xpath->query( "//select[@name='$name']/option[@selected]" ) as $option ) {
				$selected[] = $option->getAttribute( 'value' );
			}
			if ( '[]' === substr( $name, -2 ) ) {
				$values[ substr( $name, 0, -2 ) ] = $selected;
			} else {
				$this->assertCount( 1, $selected, "$name has one selected option." );
				$values[ $name ] = $selected[0];
			}
		}

		$values['dependency_notice'] = $xpath->query( "//textarea[@name='dependency_notice']" )->item( 0 )->textContent;

		return $values;
	}

	/**
	 * Create a product category.
	 *
	 * @param string $name Category name.
	 * @return int
	 */
	private function create_category( $name ) {
		return $this->factory->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => $name,
			)
		);
	}
}
