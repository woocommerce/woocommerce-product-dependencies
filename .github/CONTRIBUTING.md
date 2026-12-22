# Contributing

## Report a bug

[Open an issue](https://github.com/woocommerce/woocommerce-product-dependencies/issues/new) with the steps to reproduce it, what you expected, and your WordPress, WooCommerce and plugin versions. For help with your store, use the [WordPress.org support forum](https://wordpress.org/support/plugin/woocommerce-product-dependencies/).

Don't report security issues here. Follow the [security policy](../SECURITY.md) instead.

## Send a change

1. Fork the repository and create a branch from `trunk`.
2. Set up the project as described in the [README](../README.md#development).
3. Make the change. The [compatibility contracts](../AGENTS.md#repository-compatibility-contracts) list the data, hooks and functions that must keep working.
4. Run `pnpm run lint` and `pnpm run test`.
5. Run `pnpm run changelog add` and commit the file it creates, if users will notice the change.
6. Open a pull request against `trunk` and explain how to test it.

By contributing, you agree that your code is released under the [GPL-3.0-or-later license](../LICENSE).
