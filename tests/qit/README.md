# QIT browser tests

This package runs the existing Playwright specs in `tests/e2e` against a disposable store that [QIT](https://qit.woo.com/docs/) creates. It uses the same store fixtures and runs both checkout projects and the PHP warning check.

From the repository root, with Docker running, the QIT CLI authenticated, and the repository's build prerequisites installed, build the plugin and the package:

```bash
pnpm install --frozen-lockfile
composer install
pnpm run build:zip
package=$(node tests/qit/build.cjs)
```

QIT doesn't have this plugin yet, so `qit run:e2e woocommerce-product-dependencies` and the managed tests stop with "Could not find Woo Extension". Until it is registered, start a local QIT site and run the specs on it:

```bash
qit env:up --global-setup --test-package="$package" \
  --plugin="woocommerce-product-dependencies@$PWD/deploy/woocommerce-product-dependencies.zip" \
  --woo=stable --php=8.4
source "$(qit env:source | tail -n 1)"
(cd "$package" && bash ./run.sh)
qit env:down "$QIT_ENV_ID"
```

Once it is registered, one command does the same:

```bash
qit run:e2e woocommerce-product-dependencies \
  --zip="deploy/woocommerce-product-dependencies.zip" \
  --test-package="$package" --woo=stable --php=8.4
```

The QIT extension `product-dependencies` is another vendor's plugin. Don't run tests under that name.

The package writes a CTRF report to `results/ctrf.json`. Fix or extend the Playwright specs in `tests/e2e`, then rebuild the package. For publishing, create a fresh package directory from the merged revision so it contains only the staged fixtures and code.
