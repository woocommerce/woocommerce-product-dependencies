<?php
/**
 * WC_PD_Helpers class
 *
 * @package  WooCommerce Product Dependencies
 * @since    1.1.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper functions.
 *
 * @class    WC_PD_Helpers
 * @version  x.x.x
 */
class WC_PD_Helpers {

	/**
	 * Expression of part to merge.
	 *
	 * @since  1.2.0
	 *
	 * @param  int    $loop         Position of the part, from 0.
	 * @param  int    $count        Number of parts.
	 * @param  string $relationship Either `or` or `and`.
	 * @return string
	 */
	private static function get_part_to_merge_expression( $loop, $count, $relationship ) {

		if ( 0 === $loop ) {
			/* translators: %s: product or category name */
			$part_to_merge = __( '%s', 'woocommerce-product-dependencies' ); // phpcs:ignore WordPress.WP.I18n.NoEmptyStrings -- Translations and filters can change how the name shows.
		} elseif ( $count - 1 === $loop ) {
			/* translators: %s: product or category name */
			$part_to_merge = 'and' === $relationship ? __( ' and %s', 'woocommerce-product-dependencies' ) : __( ' or %s', 'woocommerce-product-dependencies' );
		} else {
			/* translators: %s: product or category name */
			$part_to_merge = __( ', %s', 'woocommerce-product-dependencies' );
		}

		return $part_to_merge;
	}

	/**
	 * Merges product titles.
	 *
	 * @param  WC_Product[] $products     Products.
	 * @param  string       $relationship Either `or` or `and`.
	 * @return string
	 */
	public static function merge_product_titles( $products, $relationship ) {

		$parts_to_merge = array();

		if ( ! empty( $products ) ) {

			$loop = 0;

			foreach ( $products as $product_id => $product ) {

				$part_to_merge = self::get_part_to_merge_expression( $loop, count( $products ), $relationship );

				/* @phpstan-ignore function.alreadyNarrowedType (WooCommerce 11.1 added the method. The checks also run on older versions.) */
				if ( method_exists( $product, 'is_viewable' ) ) {
					$product_viewable = $product->is_viewable();
				} else {
					$product_parent_id = $product->get_parent_id();
					$product_viewable  = ( 'publish' === $product->get_status() || current_user_can( 'edit_post', $product->get_id() ) )
						&& ( ! $product_parent_id || 'publish' === get_post_status( $product_parent_id ) || current_user_can( 'edit_post', $product_parent_id ) );
				}

				$product_permalink = $product_viewable && $product->is_visible() ? $product->get_permalink() : '';
				$product_title     = $product_viewable ? $product->get_name() : __( 'a required product', 'woocommerce-product-dependencies' );

				if ( $product_permalink ) {
					$part_to_merge = sprintf( $part_to_merge, sprintf( '&quot;<a href="%1$s">%2$s</a>&quot;', esc_url( $product_permalink ), $product_title ) );
				} else {
					$part_to_merge = sprintf( $part_to_merge, sprintf( '&quot;%s&quot;', $product_title ) );
				}

				$parts_to_merge[] = $part_to_merge;

				++$loop;
			}
		}

		if ( is_rtl() ) {
			$parts_to_merge = array_reverse( $parts_to_merge );
		}

		return implode( '', $parts_to_merge );
	}

	/**
	 * Merges category titles.
	 *
	 * @since  1.2.0
	 *
	 * @param  int[]  $category_ids Category IDs.
	 * @param  string $relationship Either `or` or `and`.
	 * @return string
	 */
	public static function merge_category_titles( $category_ids, $relationship ) {

		$parts_to_merge = array();

		if ( ! empty( $category_ids ) ) {

			$loop = 0;

			foreach ( $category_ids as $category_id ) {

				$part_to_merge      = self::get_part_to_merge_expression( $loop, count( $category_ids ), $relationship );
				$category_permalink = get_term_link( $category_id, 'product_cat' );

				$term = get_term_by( 'id', $category_id, 'product_cat' );

				if ( $term ) {
					$category_title = $term->name;
				} else {
					continue;
				}

				if ( $category_permalink && ! is_wp_error( $category_permalink ) ) {
					$part_to_merge = sprintf( $part_to_merge, sprintf( '&quot;<a href="%1$s">%2$s</a>&quot;', esc_url( $category_permalink ), $category_title ) );
				} else {
					$part_to_merge = sprintf( $part_to_merge, sprintf( '&quot;%s&quot;', $category_title ) );
				}

				$parts_to_merge[] = $part_to_merge;

				++$loop;
			}
		}

		if ( is_rtl() ) {
			$parts_to_merge = array_reverse( $parts_to_merge );
		}

		return implode( '', $parts_to_merge );
	}

	/**
	 * Return a formatted product title.
	 *
	 * @param  WC_Product|scalar $product Product or ID.
	 * @param  string            $title   Not used.
	 * @return string|false
	 */
	public static function get_product_title( $product, $title = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Public signature.

		if ( ! is_object( $product ) ) {
			$product = wc_get_product( $product );
		}

		if ( ! $product ) {
			return false;
		}

		return $product->get_formatted_name();
	}

	/**
	 * Format a product title.
	 *
	 * @deprecated  x.x.x  Not used by the plugin. Use get_product_title().
	 *
	 * @param  string $title      Product title.
	 * @param  string $identifier SKU or ID.
	 * @param  string $meta       Variation attributes.
	 * @param  bool   $paren      Whether to put the last part in parentheses.
	 * @return string
	 */
	public static function format_product_title( $title, $identifier = '', $meta = '', $paren = false ) {

		if ( $identifier && $meta ) {
			if ( $paren ) {
				/* translators: 1: product title, 2: attributes, 3: SKU or ID */
				$title = sprintf( _x( '%1$s &ndash; %2$s (%3$s)', 'product title followed by meta and sku in parenthesis', 'woocommerce-product-dependencies' ), $title, $meta, $identifier );
			} else {
				/* translators: 1: SKU or ID, 2: product title, 3: attributes */
				$title = sprintf( _x( '%1$s &ndash; %2$s &ndash; %3$s', 'sku followed by product title and meta', 'woocommerce-product-dependencies' ), $identifier, $title, $meta );
			}
		} elseif ( $identifier ) {
			if ( $paren ) {
				/* translators: 1: product title, 2: SKU or ID */
				$title = sprintf( _x( '%1$s (%2$s)', 'product title followed by sku in parenthesis', 'woocommerce-product-dependencies' ), $title, $identifier );
			} else {
				/* translators: 1: SKU or ID, 2: product title */
				$title = sprintf( _x( '%1$s &ndash; %2$s', 'sku followed by product title', 'woocommerce-product-dependencies' ), $identifier, $title );
			}
		} elseif ( $meta ) {
			if ( $paren ) {
				/* translators: 1: product title, 2: attributes */
				$title = sprintf( _x( '%1$s (%2$s)', 'product title followed by meta in parenthesis', 'woocommerce-product-dependencies' ), $title, $meta );
			} else {
				/* translators: 1: product title, 2: attributes */
				$title = sprintf( _x( '%1$s &ndash; %2$s', 'product title followed by meta', 'woocommerce-product-dependencies' ), $title, $meta );
			}
		}

		return $title;
	}
}
