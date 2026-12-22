<?php
/**
 * WC_PD_Admin class
 *
 * @package  WooCommerce Product Dependencies
 * @since    x.x.x
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Dependencies tab in the product settings. The hooks are on the main class, which calls these methods.
 *
 * @class    WC_PD_Admin
 * @version  x.x.x
 */
class WC_PD_Admin {

	/**
	 * Include scripts.
	 *
	 * @param  WC_Product_Dependencies $plugin Instance that the hook runs on.
	 * @return void
	 */
	public static function enqueue_scripts( $plugin ) {

		$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		wp_register_script( 'wc-pd-writepanels', $plugin->plugin_url() . '/assets/js/wc-pd-writepanels' . $suffix . '.js', array( 'jquery' ), $plugin->version, false );

		$screen    = get_current_screen();
		$screen_id = $screen ? $screen->id : '';

		if ( 'product' === $screen_id ) {
			wp_enqueue_script( 'wc-pd-writepanels' );
		}
	}

	/**
	 * Add the "Product Dependencies" panel tab.
	 *
	 * @param  array<string, array<string, mixed>> $tabs Product data tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public static function add_tab( $tabs ) {

		$tabs['dependencies'] = array(
			'label'  => __( 'Dependencies', 'woocommerce-product-dependencies' ),
			'target' => 'tied_products_data',
			'class'  => array( 'show_if_simple', 'show_if_variable', 'show_if_bundle', 'show_if_composite', 'linked_product_options', 'show_if_booking', 'show_if_phive_booking' ),
		);

		return $tabs;
	}

	/**
	 * Add Product Data tab section.
	 *
	 * @param  WC_Product_Dependencies $plugin Instance that the hook runs on.
	 * @return void
	 */
	public static function render_panel( $plugin ) {

		global $post, $product_object;

		if ( empty( $product_object ) || ! is_a( $product_object, 'WC_Product' ) ) {
			$product_object = wc_get_product( $post->ID );
		}

		if ( ! $product_object ) {
			return;
		}

		$tied_products     = $plugin->get_tied_product_ids( $product_object );
		$tied_categories   = $plugin->get_tied_category_ids( $product_object );
		$dependency_type   = $plugin->get_dependency_type( $product_object );
		$selection_type    = $plugin->get_dependency_selection_type( $product_object );
		$dependency_notice = $plugin->get_dependency_notice( $product_object );

		$product_options  = array();
		$category_options = array();

		foreach ( $tied_products as $item_id ) {

			$title = WC_PD_Helpers::get_product_title( $item_id );

			if ( $title ) {
				$product_options[ $item_id ] = wp_strip_all_tags( $title );
			}
		}

		$product_categories = (array) get_terms(
			array(
				'taxonomy' => 'product_cat',
				'get'      => 'all',
			)
		);

		foreach ( $product_categories as $product_category ) {
			$category_options[ $product_category->term_id ] = $product_category->name;
		}

		// Select2 needs an inline width. Use the same one as the WooCommerce "Upsells" field.
		$width = 'width: 55%;';

		?>
		<div id="tied_products_data" class="panel woocommerce_options_panel wc-metaboxes-wrapper hidden">
			<div class="options_group">
				<?php
				woocommerce_wp_select(
					array(
						'id'      => 'product_dependencies_dropdown',
						'label'   => __( 'Product dependencies', 'woocommerce-product-dependencies' ),
						'options' => array(
							'product_ids'  => __( 'Select products', 'woocommerce-product-dependencies' ),
							'category_ids' => __( 'Select categories', 'woocommerce-product-dependencies' ),
						),
						'value'   => $selection_type,
					)
				);
				?>
				<div id="product_ids_dependencies_choice">
					<?php
					woocommerce_wp_select(
						array(
							'id'                => 'tied_products',
							'name'              => 'tied_products[]',
							'class'             => 'wc-product-search',
							'style'             => $width,
							'label'             => __( 'Required products', 'woocommerce-product-dependencies' ),
							'description'       => __( 'Restrict product access based on the ownership or purchase of <strong>any</strong> product or variation added to this list.', 'woocommerce-product-dependencies' ),
							'desc_tip'          => true,
							'options'           => $product_options,
							'value'             => array_keys( $product_options ),
							'custom_attributes' => array(
								'multiple'         => 'multiple',
								'data-limit'       => '500',
								'data-action'      => 'woocommerce_json_search_products_and_variations',
								'data-placeholder' => __( 'Search for products and variations&hellip;', 'woocommerce-product-dependencies' ),
							),
						)
					);
					?>
				</div>
				<div id="category_ids_dependencies_choice">
					<?php
					woocommerce_wp_select(
						array(
							'id'                => 'tied_categories',
							'name'              => 'tied_categories[]',
							'class'             => 'multiselect wc-enhanced-select',
							'style'             => $width,
							'label'             => __( 'Required categories', 'woocommerce-product-dependencies' ),
							'options'           => $category_options,
							'value'             => array_map( 'intval', $tied_categories ),
							'custom_attributes' => array(
								'multiple'         => 'multiple',
								'data-placeholder' => __( 'Select product categories&hellip;', 'woocommerce-product-dependencies' ),
							),
						)
					);
					?>
				</div>
				<?php
				woocommerce_wp_select(
					array(
						'id'          => 'dependency_type',
						'label'       => __( 'Dependency type', 'woocommerce-product-dependencies' ),
						'description' => __( '<strong>Ownership</strong>: the customer bought a required item before. <strong>Purchase</strong>: a required item is in the cart. <strong>Either</strong>: one of the two is enough.', 'woocommerce-product-dependencies' ),
						'desc_tip'    => true,
						'options'     => array(
							WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP => __( 'Ownership', 'woocommerce-product-dependencies' ),
							WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE  => __( 'Purchase', 'woocommerce-product-dependencies' ),
							WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER    => __( 'Either', 'woocommerce-product-dependencies' ),
						),
						'value'       => $dependency_type,
					)
				);
				woocommerce_wp_textarea_input(
					array(
						'id'          => 'dependency_notice',
						'value'       => $dependency_notice,
						'label'       => __( 'Custom notice', 'woocommerce-product-dependencies' ),
						'description' => __( 'Notice to display instead of the default one.', 'woocommerce-product-dependencies' ),
						'desc_tip'    => true,
					)
				);
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Returns the submitted settings by meta key. A null value means that the meta must be deleted.
	 * Unknown dropdown values are left out, so the saved ones stay.
	 *
	 * WooCommerce checks the nonce before it saves a product.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_posted_meta() {

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$meta = array(
			'_tied_categories' => null,
			'_tied_products'   => null,
		);

		if ( ! empty( $_POST['tied_categories'] ) && is_array( $_POST['tied_categories'] ) ) {
			$meta['_tied_categories'] = array_map( 'intval', wp_unslash( $_POST['tied_categories'] ) );
		}

		if ( ! empty( $_POST['tied_products'] ) ) {

			$tied_ids = wp_unslash( $_POST['tied_products'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Converted to integers below.

			if ( is_array( $tied_ids ) ) {
				$tied_ids = array_map( 'intval', $tied_ids );
			} else {
				$tied_ids = array_filter( array_map( 'intval', explode( ',', $tied_ids ) ) );
			}

			$meta['_tied_products'] = $tied_ids;
		}

		$dependency_type = isset( $_POST['dependency_type'] ) ? sanitize_text_field( wp_unslash( $_POST['dependency_type'] ) ) : '';
		$selection_type  = isset( $_POST['product_dependencies_dropdown'] ) ? sanitize_text_field( wp_unslash( $_POST['product_dependencies_dropdown'] ) ) : '';

		if ( in_array( $dependency_type, array( '1', '2', '3' ), true ) ) {
			$meta['_dependency_type'] = $dependency_type;
		}

		if ( in_array( $selection_type, array( 'product_ids', 'category_ids' ), true ) ) {
			$meta['_dependency_selection_type'] = $selection_type;
		}

		$meta['_dependency_notice'] = empty( $_POST['dependency_notice'] ) ? null : wp_kses_post( wp_unslash( $_POST['dependency_notice'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return $meta;
	}
}
