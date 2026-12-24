# Contributing

## Report a bug

[Open an issue](https://github.com/woocommerce/woocommerce-product-dependencies/issues/new) with the steps to reproduce it, what you expected, and your WordPress, WooCommerce and plugin versions. For help with your store, use the [WordPress.org support forum](https://wordpress.org/support/plugin/woocommerce-product-dependencies/).

Don't report security issues here. Follow the [security policy](../SECURITY.md) instead.

## Send a change

1. Fork the repository and create a branch from `trunk`.
2. Set up the project as described in the [README](../README.md#development).
3. Make the change. [AGENTS.md](../AGENTS.md) has the commands, the rules for every change and the [contracts](../AGENTS.md#contracts-specific-to-woocommerce-product-dependencies): the data, hooks and functions that must keep working.
4. Run `pnpm run lint` and the [tests](../tests/README.md) that cover the change.
5. Add a change file with `pnpm run changelog add` if users will notice the change.
6. Open a pull request against `trunk` and explain how to test it.

By contributing, you agree that your code is released under the [GPL-3.0-or-later license](../LICENSE).
