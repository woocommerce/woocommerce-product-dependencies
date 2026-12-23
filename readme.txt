=== WooCommerce Product Dependencies ===

Contributors: automattic, woocommerce, SomewhereWarm
Tags: woocommerce, products, dependencies, prerequisite, restrict
Requires at least: 7.1
Requires PHP: 7.4
Tested up to: 7.2
WC requires at least: 11.3
WC tested up to: 11.4
Stable tag: 2.0.3
License: GNU General Public License v3.0
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Restrict access to any WooCommerce product, depending on the ownership and/or purchase of other required products.


== Description ==

Sell a product only to customers who already own, or are buying, another one. For example, sell a refill only to customers who own the machine, or an advanced course only to customers who bought the first one.

This free plugin adds a **Dependencies** tab to your products. Use it to choose which other products a customer needs before they can buy this one.

Features:

* **Require products or categories**: Choose specific products and variations, or accept any product from the categories you select.
* **Check past orders, the cart, or both**: The required product can be one the customer already owns, one that's in the cart, or either.
* **Default or custom notices**: Customers see what they need to buy first. You can replace the default notice with your own for each product.

Do you need plans, member pricing or restricted content? Take a look at [WooCommerce Memberships](https://woocommerce.com/products/woocommerce-memberships/).

The [source code](https://github.com/woocommerce/woocommerce-product-dependencies/) is available on GitHub.

Like this plugin? Take a look at our other WooCommerce extensions:

* [Product Bundles](https://woocommerce.com/products/product-bundles/)
* [Composite Products](https://woocommerce.com/products/composite-products/)
* [Min/Max Quantities](https://woocommerce.com/products/minmax-quantities/)
* [Conditional Shipping and Payments](https://woocommerce.com/products/conditional-shipping-and-payments/)
* [Product Recommendations](https://woocommerce.com/products/product-recommendations/)


== Installation ==

1. Make sure that WooCommerce is installed and active.
2. In your WordPress dashboard, go to **Plugins** and choose to add a new plugin.
3. Search for **WooCommerce Product Dependencies**.
4. Click **Install Now**, then **Activate**.


== Documentation ==

The plugin checks dependencies when a customer adds a product to the cart, and again in the cart and at checkout. If a dependency isn't met, the customer sees a notice and can't buy the product.

= Creating Dependencies =

To add dependencies to a product:

1. Edit the product and go to **Product data > Dependencies**.
2. Under **Product dependencies**, choose **Select products** or **Select categories**, then add the products, variations or categories to require.
3. Choose a **Dependency type**.
4. If you want to replace the default notice, enter a **Custom notice**.
5. **Update** the product to save your changes.

= Dependency Types =

* **Ownership**: The customer must have bought a required product in a past order.
* **Purchase**: A required product must be in the cart. Past orders don't count.
* **Either**: The customer must have bought a required product, or have one in the cart.


== Frequently Asked Questions ==

= Which past orders count as ownership? =

Paid orders, which are orders with the **Processing** or **Completed** status by default. The order must belong to the customer's account or use the account's email address as the billing email. Orders that are pending payment, on hold, cancelled or fully refunded don't count.

= Can guests buy products with dependencies? =

It depends on the dependency type. With **Purchase**, guests only need a required product in the cart. With **Either**, they can add a required product to the cart, or log in so that the plugin can check their past orders. With **Ownership**, they must log in.

= Does it work with variations? =

Yes. You can require a specific variation, or require a variable product and accept any of its variations. Dependencies that you add to a variable product apply to all of its variations.

= If I add several products or categories, does the customer need all of them? =

No, any one of them is enough.

= Is this the same as Product Dependencies for WooCommerce? =

No. [Product Dependencies for WooCommerce](https://woocommerce.com/products/product-dependencies/) is a separate, paid extension by W7S. It has more kinds of rules, such as user roles, product tags and total spend. This plugin is free, and checks only past orders and the cart.


== Screenshots ==

1. The **Dependencies** tab, under **Product data**, where you choose the required products or categories.
2. The notice that customers see when they don't have a required product.


== Changelog ==

= 2.0.3 =
* Fix - Ownership dependencies now recognize past purchases on stores using High-Performance Order Storage (HPOS).

= 2.0.2 =
* Fix - Prevent unpublished dependency names from appearing in customer notices.

= 2.0.1 =
* Tweak - Updated author links.

= 2.0.0 =
* Important - New: PHP 7.4+ is now required.
* Important - New: WooCommerce 8.2+ is now required.
* Important - New: WordPress 6.2+ is now required.

= 1.2.8 =
* Feature - Declared compatibility with the new High-Performance Order Tables.

= 1.2.7 =
* Fix - Prevent products from satisfying their own dependencies.

= 1.2.6 =
* Tweak - Declared support for WooCommerce 5.0.

= 1.2.5 =
* Tweak - Declared support for WooCommerce 4.2.

= 1.2.4 =
* Tweak - Declared support for WC 4.1 and WP 5.4.

= 1.2.3 =
* Tweak - Updated plugin headers to declare support for WC 3.9 and WP 5.3.

= 1.2.2 =
* Fix - Remove esc_html when rendering custom notices.

= 1.2.1 =
* Fix - Products with "Purchase"-type category dependencies cannot be added to the cart although a variation of a product that belongs to the required category has been added to the cart.

= 1.2.0 =
* Feature - Introduced category-based dependencies.
* Feature - Added custom dependency notices.
* Feature - Added AND/OR dependency relationship. Can be activated for specific products using the 'wc_pd_dependency_relationship' filter.
* Tweak - Tweaked default notices.

= 1.1.3 =
* Tweak - Updated description.
* Tweak - Added WooCommerce version headers.

= 1.1.2 =
* Fix - Variable product dependencies not validated correctly in the cart.

= 1.1.1 =
* Fix - Dependencies not working under WC < 3.0 after last update. Fixed!

= 1.1.0 =
* Refactored and cleaned up plugin.
* Fix - Added support for WooCommerce 3.0.
* Tweak - Add links to dependent products in notices.

= 1.0.7 =
* Fix - Stray "or" in dependent products list when only one dependency is present.
* Localization - Added Brazilian Portuguese translation.

= 1.0.6 =
* Fix - PHP array_values warning.

= 1.0.5 =
* Fix - WC 2.3 support.

= 1.0.4 =
* Localization - Added Brazilian translation (robertopc)

= 1.0.3 =
* Fix - Saving bug

= 1.0.2 =
* Fix - WC detection fix

= 1.0.1 =
* Tweak - Styling support for WooCommerce v2 write-panels

= 1.0 =
* Initial release


== Upgrade Notice ==

= 1.2.7 =
Prevent products from satisfying their own dependencies.
