<?php
/**
 * WC_PD_Notices class
 *
 * @package  WooCommerce Product Dependencies
 * @since    x.x.x
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the default notices for restricted products.
 *
 * @class    WC_PD_Notices
 * @version  x.x.x
 */
class WC_PD_Notices {

	/**
	 * Returns the notice for a restricted product without a custom one.
	 *
	 * @param  WC_Product           $product Restricted product.
	 * @param  array<string, mixed> $check   From WC_Product_Dependencies::check_dependencies().
	 * @return string
	 */
	public static function get_default_notice( $product, $check ) {

		$product_title = $product->get_title();

		if ( 'product_ids' === $check['selection_type'] ) {

			$required_msg = WC_PD_Helpers::merge_product_titles( $check['tied_products'], $check['relationship'] );

			if ( $check['has_multiple'] ) {
				if ( 'and' === $check['relationship'] ) {
					$action_msg   = __( 'all required products', 'woocommerce-product-dependencies' );
					$action_msg_2 = __( 'these products', 'woocommerce-product-dependencies' );
				} else {
					$action_msg = __( 'a required product', 'woocommerce-product-dependencies' );
				}
			} else {
				$action_msg = $required_msg;
			}
		} else {

			$merged_category_titles = WC_PD_Helpers::merge_category_titles( $check['tied_ids'], $check['relationship'] );

			if ( $check['has_multiple'] ) {
				if ( 'and' === $check['relationship'] ) {
					/* translators: %s: category names */
					$required_msg = sprintf( __( 'one or more products from the %s categories', 'woocommerce-product-dependencies' ), $merged_category_titles );
					$action_msg   = __( 'one or more products from all required categories', 'woocommerce-product-dependencies' );
				} else {
					/* translators: %s: category names */
					$required_msg = sprintf( __( 'a product from the %s category', 'woocommerce-product-dependencies' ), $merged_category_titles );
					$action_msg   = __( 'a qualifying product', 'woocommerce-product-dependencies' );
				}
			} else {
				/* translators: %s: category names */
				$required_msg = sprintf( __( 'a product from the %s category', 'woocommerce-product-dependencies' ), $merged_category_titles );
				$action_msg   = $required_msg;
			}
		}

		if ( WC_Product_Dependencies::DEPENDENCY_TYPE_OWNERSHIP === $check['type'] ) {

			if ( is_user_logged_in() ) {
				/* translators: 1: product name, 2: required products or categories */
				$msg = __( 'Access to &quot;%1$s&quot; is restricted to customers who have previously purchased %2$s.', 'woocommerce-product-dependencies' );
			} else {
				/* translators: 1: product name, 2: required products or categories, 3: login URL */
				$msg = __( 'Access to &quot;%1$s&quot; is restricted to customers who have previously purchased %2$s. Please <a href="%3$s">log in</a> to validate ownership and try again.', 'woocommerce-product-dependencies' );
			}

			return sprintf( $msg, $product_title, $required_msg, wp_login_url() );

		} elseif ( WC_Product_Dependencies::DEPENDENCY_TYPE_EITHER === $check['type'] ) {

			if ( is_user_logged_in() ) {

				if ( 'and' === $check['relationship'] && $check['has_multiple'] && count( $check['owned_ids'] ) ) {

					if ( 'product_ids' === $check['selection_type'] ) {

						$owned_msg  = WC_PD_Helpers::merge_product_titles( array_intersect_key( $check['tied_products'], array_flip( $check['owned_product_ids'] ) ), 'and' );
						$action_msg = WC_PD_Helpers::merge_product_titles( array_intersect_key( $check['tied_products'], array_flip( array_diff( $check['tied_ids'], $check['owned_product_ids'] ) ) ), 'and' );

					} else {

						$owned_category_titles = WC_PD_Helpers::merge_category_titles( $check['owned_ids'], 'and' );
						$owned_products_msg    = _n( 'a product', 'some products', count( $check['owned_product_ids'] ), 'woocommerce-product-dependencies' );
						/* translators: 1: "a product" or "some products", 2: category names */
						$owned_msg = sprintf( _n( '%1$s from the %2$s category', '%1$s from the %2$s categories', count( $check['owned_ids'] ), 'woocommerce-product-dependencies' ), $owned_products_msg, $owned_category_titles );

						$action_category_titles = WC_PD_Helpers::merge_category_titles( array_diff( $check['tied_ids'], $check['owned_ids'] ), 'and' );
						/* translators: %s: category names */
						$action_msg = sprintf( _n( 'one or more products from the %s category', 'one or more products from the %s categories', count( $check['tied_ids'] ) - count( $check['owned_ids'] ), 'woocommerce-product-dependencies' ), $action_category_titles );
					}

					/* translators: 1: product name, 2: required products or categories, 3: products or categories to add, 4: products or categories already purchased */
					$msg = __( '&quot;%1$s&quot; requires purchasing %2$s. Please add %3$s to your cart and try again (you have already purchased %4$s).', 'woocommerce-product-dependencies' );

					return sprintf( $msg, $product_title, $required_msg, $action_msg, $owned_msg );

				} else {

					/* translators: 1: product name, 2: required products or categories, 3: products or categories to add */
					$msg = __( '&quot;%1$s&quot; requires purchasing %2$s. To get access to this product now, please add %3$s to your cart.', 'woocommerce-product-dependencies' );

					return sprintf( $msg, $product_title, $required_msg, $action_msg );
				}
			} else {

				/* translators: 1: product name, 2: required products or categories, 3: products or categories that may have been purchased, 4: products or categories to add, 5: login URL */
				$msg = __( '&quot;%1$s&quot; requires purchasing %2$s. If you have previously purchased %3$s, please <a href="%5$s">log in</a> to verify ownership and try again. Alternatively, get access to &quot;%1$s&quot; now by adding %4$s to your cart.', 'woocommerce-product-dependencies' );

				return sprintf( $msg, $product_title, $required_msg, isset( $action_msg_2 ) ? $action_msg_2 : $action_msg, $action_msg, wp_login_url() );
			}
		} else {

			/* translators: 1: product name, 2: required products or categories, 3: products or categories to add */
			$msg = __( '&quot;%1$s&quot; is only available in combination with %2$s. To purchase this product, please add %3$s to your cart.', 'woocommerce-product-dependencies' );

			return sprintf( $msg, $product_title, $required_msg, $action_msg );
		}
	}
}
