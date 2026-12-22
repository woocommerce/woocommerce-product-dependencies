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

**Important**: Requires WordPress 7.1+, WooCommerce 11.3+ and PHP 7.4+.

**Important**: The code in this plugin is provided "as is". Support via the WordPress.org forum is provided on a **voluntary** basis only.

## Development

Use the Node.js version in `.nvmrc`, the pnpm version in `package.json`, PHP 8.4 and Composer 2. Put WP-CLI 2.12.0 on `PATH` to generate the translation template, and install `zip` for packaging.

```bash
nvm use
pnpm install --frozen-lockfile
composer install
composer --working-dir=tools/php-quality install
pnpm run build       # Build the admin script and the translation template
pnpm run build:zip   # Build deploy/woocommerce-product-dependencies.zip
pnpm run lint        # PHP, JavaScript, package.json and Markdown checks
pnpm run phpstan     # Static analysis
pnpm run test:build  # Check the asset build and the shared tooling version and checksum
```

With Docker running, start a local store with every kind of dependency set up:

```bash
pnpm run env:dev:start  # Start the development site at http://localhost:8888
pnpm run env:dev:seed   # Add store settings, sample products and restricted products
```

See [AGENTS.md](AGENTS.md#wp-env) for the logins, the seeded products and how to use other ports.

Run the browser tests against the packaged plugin, also with Docker:

```bash
pnpm run test:e2e:install  # Install the browser (once)
pnpm run test:e2e:setup    # Package the plugin and start a seeded site at http://localhost:8889
pnpm run test:e2e          # Test the classic and block cart and checkout
```

See [AGENTS.md](AGENTS.md#browser-tests) for the other commands.

`pnpm install` also sets up a pre-commit hook that checks the staged files.

Changes that users will notice need a changelog entry. Run `pnpm run changelog add` and commit the file it creates; `pnpm run changelog:check` checks it.

Edit the admin script in `src/js/`. `assets/` is generated and not committed, so run `pnpm run build` before you use the plugin from a checkout.

`@woocommerce/extension-tooling` provides the shared commands, and `config.woo` in `package.json` holds this plugin's settings for them. `bash bin/woo-config.sh` validates the settings and prints them with the defaults applied.

[CodeRabbit](https://docs.coderabbit.ai/platforms/github-com) reviews pull requests against the default branch once its GitHub App has access to this repository. `.coderabbit.yaml` holds its settings. Comment `@coderabbitai review` to ask for a review, or add `@coderabbitai ignore` to the pull request description to skip it.

See [CONTRIBUTING.md](.github/CONTRIBUTING.md) to report a bug or send a change, and [AGENTS.md](AGENTS.md) for the code structure and the data and hooks that must stay compatible. Report security issues as described in [SECURITY.md](SECURITY.md).

### PHP tests

PHPUnit runs the plugin with real WordPress and WooCommerce. Install both with an empty MySQL database. The installer needs Subversion and the `mysql` client, and it **drops and recreates the database you name**. Then run the suite:

```bash
bash bin/install.sh <db-name> <db-user> <db-pass> [db-host] [wp-version] [wc-version]
pnpm run test:php                                 # Orders stored as posts
WC_PD_TEST_ORDER_STORAGE=hpos pnpm run test:php   # Orders in HPOS tables, sync off
pnpm run test:php:isolated                        # Tooling tests, no WordPress needed
```

The installer uses `/tmp/wordpress`, `/tmp/wordpress-tests-lib` and `/tmp/woocommerce`. To use other directories, set `WP_CORE_DIR`, `WP_TESTS_DIR` and `WC_CORE_DIR` for both commands. Arguments after the script name go to PHPUnit, for example `pnpm run test:php --filter ownership`.

With Docker, `pnpm run env:test:start` and `pnpm run test:php:env` run the same suite without a local database.
