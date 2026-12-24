# Tests

The daily commands, the ports and the worktree port export are in [AGENTS.md](../AGENTS.md#commands). This guide holds the rest.

## Development site

`pnpm run env:dev:seed` sets up the store once; `pnpm run env:dev:reset` wipes it and seeds it again. Log in as `admin` / `password`, or as `customer` / `password` after the seed.

The seed sets up Dummy payments, shipping and tax, and adds WooCommerce sample products and a "Restricted" category. That category holds one product for each dependency type, by product ("Membership" or "Day Pass") and by category ("Courses"). `customer` has a completed order for "Membership" and "Beginner Course", so the ownership and either rules pass for them. To see those rules block, use a guest or `admin`.

Edit the seeded products in `tests/_support/docker/bin/seed_dependencies.php`.

## PHPUnit

PHPUnit runs the plugin with real WordPress and WooCommerce. On your machine, install both with a MySQL database kept for the tests. The installer needs Subversion, Git and the `mysql` client, and it **drops and recreates the database you name**.

```bash
bash bin/install.sh <db-name> <db-user> <db-pass> [db-host] [wp-version] [wc-version]
pnpm run test:php                                 # Orders stored as posts
WC_PD_TEST_ORDER_STORAGE=hpos pnpm run test:php   # Orders in HPOS tables, sync off
pnpm run test:php --filter ownership              # Tests whose name matches
pnpm run test:php:isolated                        # Changelog and version checks, no WordPress
```

The installer uses `/tmp/wordpress`, `/tmp/wordpress-tests-lib` and `/tmp/woocommerce`. To use other directories, set `WP_CORE_DIR`, `WP_TESTS_DIR` and `WC_CORE_DIR` for the installer and for the tests.

With Docker, `pnpm run env:test:start` and then `pnpm run test:php:env` run the same suite on the tests site, without a local database. The first run installs WordPress and WooCommerce. Set `WC_ORDER_DATASTORE=hpos` for HPOS there: `WC_PD_TEST_ORDER_STORAGE` does not reach the container. `pnpm run test:php:env:help` lists the options.

- `tests/bootstrap.php` stops the run if the requested order storage isn't active.
- Extend `WC_PD_Test_Case` in `tests/framework/`. It starts every test as a guest with an empty cart. Use real products and orders, not mocks.
- `config.woo.phpunit.legs` in `package.json` lists the PHP, WordPress and WooCommerce versions CI tests. The minimum leg reads its versions from the plugin header.

## Browser tests

`bin/link_plugins.js` writes the browser test site's config, `.wp-env.e2e.json`, from `.wp-env.test.json`. Run `pnpm run test:e2e:install` once to install the browser. `bash bin/e2e.sh help` lists the commands and variables.

- `test:e2e:setup` unpacks the ZIP to `deploy/e2e-plugin/`, which the site runs. Set `E2E_PLUGIN_ZIP` to test a ZIP you already have, and `E2E_FILTER=<regex>` to run the tests whose title matches.
- The `legacy` project uses the classic cart and checkout with Storefront, and `blocks` uses the block versions with Twenty Twenty-Five. `warnings` runs last and fails if the plugin logged a PHP warning.
- Keep the suite small. Rule combinations belong in PHPUnit.
- `provision.php` in `tests/_support/docker/mu-plugins/` adds the products the specs use. Run `pnpm run test:e2e:reset` after you edit it.

## QIT and Playground

[`tests/qit`](qit/README.md) runs the same specs on a QIT site. `config.woo.capabilities.qit` stays off until the plugin is registered in QIT and the repository has the QIT secrets, because the scheduled QIT runs would fail.

[`tests/playground`](playground/README.md) holds the files for the pull request preview.
