<?php
/**
 * One-off store setup for WordPress Playground previews. Not part of the plugin ZIP.
 *
 * A Blueprint step runs this once, after WordPress has loaded and WooCommerce and this
 * plugin are active. It sets up the store, a few products with dependencies, and a past
 * order for the logged-in administrator.
 *
 * @package WooCommerce Product Dependencies
 */

defined( 'ABSPATH' ) || exit;

// No setup wizard, no "coming soon" page in front of the store.
delete_transient( '_wc_activation_redirect' );
update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );
update_option( 'woocommerce_coming_soon', 'no' );

// A store that can take an order: pages, and a payment method that needs no account.
WC_Install::create_pages();
update_option(
	'woocommerce_cod_settings',
	array(
		'enabled'            => 'yes',
		'enable_for_virtual' => 'yes',
	)
);

/**
 * Creates a published, virtual product.
 *
 * @param string $name        Product name.
 * @param string $description Short description.
 * @param array  $meta        Dependency meta, as the Dependencies tab saves it.
 * @param array  $categories  Category term IDs.
 * @return WC_Product_Simple
 */
function wc_pd_playground_product( $name, $description, $meta = array(), $categories = array() ) {
	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_short_description( $description );
	$product->set_regular_price( '10' );
	$product->set_virtual( true );
	$product->set_category_ids( $categories );

	foreach ( $meta as $key => $value ) {
		$product->update_meta_data( $key, $value );
	}

	$product->save();

	return $product;
}

$courses = wp_insert_term( 'Courses', 'product_cat' );

$membership = wc_pd_playground_product( 'Membership', 'You already own this product.' );
$day_pass   = wc_pd_playground_product( 'Day Pass', 'You do not own this product yet.' );
wc_pd_playground_product( 'Beginner Course', 'A product in the Courses category.', array(), array( $courses['term_id'] ) );

wc_pd_playground_product(
	'Members Bonus',
	'Requires ownership of the Membership, which you have. You can add it to the cart.',
	array(
		'_dependency_selection_type' => 'product_ids',
		'_dependency_type'           => (string) WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP,
		'_tied_products'             => array( $membership->get_id() ),
	)
);
wc_pd_playground_product(
	'Day Pass Upgrade',
	'Requires ownership or purchase of the Day Pass. Add the Day Pass to the cart first.',
	array(
		'_dependency_selection_type' => 'product_ids',
		'_dependency_type'           => (string) WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER,
		'_tied_products'             => array( $day_pass->get_id() ),
	)
);
wc_pd_playground_product(
	'Course Workbook',
	'Requires purchase of any product in the Courses category. Add the Beginner Course to the cart first.',
	array(
		'_dependency_selection_type' => 'category_ids',
		'_dependency_type'           => (string) WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE,
		'_tied_categories'           => array( $courses['term_id'] ),
	)
);

// The administrator already owns the Membership.
$wc_pd_order = wc_create_order( array( 'customer_id' => 1 ) );
$wc_pd_order->add_product( $membership );
$wc_pd_order->calculate_totals();
$wc_pd_order->update_status( 'completed' );

// Product and page links need pretty permalinks.
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
