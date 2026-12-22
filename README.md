# [WooCommerce Product Dependencies](https://wordpress.org/plugins/woocommerce-product-dependencies/)

## Description

Lightweight WooCommerce plugin that allows you to restrict access to any product, depending on the ownership and/or purchase of other, required products.

![Notice shown when a product's dependencies are not met](https://user-images.githubusercontent.com/1783726/35614870-2869cf80-0679-11e8-9420-e763fd813593.png)

Features:

* **Conditional product access** based on the ownership and/or purchase of required products.
* Streamlined admin interface – product dependencies are entered in a dedicated **Dependencies** tab.
* Support for multiple product dependencies.
* Support for "ownership", "purchase" and "ownership/purchase" dependency types.

![Dependencies tab in the product editor](https://user-images.githubusercontent.com/1783726/35614868-27ad448c-0679-11e8-86f1-ce6970b5490a.png)

**Important**: Requires WooCommerce 2.2+. WooCommerce 3.0+ or higher recommended.

**Important**: The code in this plugin is provided "as is". Support via the WordPress.org forum is provided on a **voluntary** basis only.

## Development

Use the Node.js version in `.nvmrc`, the pnpm version in `package.json`, PHP 8.4 and Composer 2.

```bash
nvm use
pnpm install --frozen-lockfile
composer install
pnpm run build       # Check text domains and minify the admin script
pnpm run lint        # PHP syntax, package.json and Markdown checks
pnpm run test:build  # Check the shared tooling version and checksum
```

`@woocommerce/extension-tooling` provides the shared commands, and `config.woo` in `package.json` holds this plugin's settings for them. `bash bin/woo-config.sh` validates the settings and prints them with the defaults applied.

When you change the `@woocommerce/extension-tooling` version, update the version and SHA-512 in `bin/extension-tooling.sh` too.

Development happens on the `trunk` branch. Open pull requests against it.
