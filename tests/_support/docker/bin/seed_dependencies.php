<?php
/**
 * Adds one restricted product per dependency type and selection, the products they
 * require, and a completed order for the seeded customer.
 *
 * Runs on the development site only, through `wp eval-file`.
 *
 * @package WooCommerce Product Dependencies
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates a published, virtual product.
 *
 * @param string $name     Product name.
 * @param int    $category Category term ID.
 * @param array  $meta     Dependency meta, as the Dependencies tab saves it.
 * @return WC_Product_Simple
 */
function wc_pd_seed_product( $name, $category, $meta = array() ) {
	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_regular_price( '10' );
	$product->set_virtual( true );
	$product->set_category_ids( array( $category ) );

	foreach ( $meta as $key => $value ) {
		$product->update_meta_data( $key, $value );
	}

	$product->save();

	return $product;
}

$category_ids = array();
foreach ( array( 'Courses', 'Restricted' ) as $category_name ) {
	$category = wp_insert_term( $category_name, 'product_cat' );
	if ( is_wp_error( $category ) ) {
		WP_CLI::error( $category->get_error_message() );
	}
	$category_ids[ $category_name ] = $category['term_id'];
}

// The customer has already bought the first product of each kind, but not the second.
$membership = wc_pd_seed_product( 'Membership', (int) get_option( 'default_product_cat' ) );
$day_pass   = wc_pd_seed_product( 'Day Pass', (int) get_option( 'default_product_cat' ) );
$course     = wc_pd_seed_product( 'Beginner Course', $category_ids['Courses'] );
wc_pd_seed_product( 'Advanced Course', $category_ids['Courses'] );

$dependency_types = array(
	'Ownership' => WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP,
	'Purchase'  => WC_Product_Dependencies::DEPENDENCY_TYPE_PURCHASE,
	'Either'    => WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER,
);

foreach ( $dependency_types as $label => $dependency_type ) {
	wc_pd_seed_product(
		"{$label} by product",
		$category_ids['Restricted'],
		array(
			'_dependency_selection_type' => 'product_ids',
			'_dependency_type'           => (string) $dependency_type,
			'_tied_products'             => array( $membership->get_id(), $day_pass->get_id() ),
		)
	);
	wc_pd_seed_product(
		"{$label} by category",
		$category_ids['Restricted'],
		array(
			'_dependency_selection_type' => 'category_ids',
			'_dependency_type'           => (string) $dependency_type,
			'_tied_categories'           => array( $category_ids['Courses'] ),
		)
	);
}

$customer   = new WC_Customer( get_user_by( 'login', 'customer' )->ID );
$past_order = wc_create_order( array( 'customer_id' => $customer->get_id() ) );
$past_order->add_product( $membership );
$past_order->add_product( $course );
$past_order->set_address( $customer->get_billing(), 'billing' );
$past_order->set_payment_method( 'dummy' );
$past_order->calculate_totals();
$past_order->payment_complete();
$past_order->update_status( 'completed' );

WP_CLI::log( 'Restricted products: ' . get_term_link( $category_ids['Restricted'], 'product_cat' ) );
WP_CLI::log( "Past order #{$past_order->get_id()} for customer: Membership and Beginner Course" );
