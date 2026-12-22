# WordPress Playground previews

The shared `plugin-test-the-build.yml` workflow in `woocommerce/.github` uses these files to prepare the WordPress Playground preview and its pull request comment. The plugin ZIP excludes `tests/`.

| File | Purpose |
| --- | --- |
| `setup.php` | One-off setup: store pages, a payment method, sample products with dependencies, and a past order for the administrator. |
| `blueprint-browser.json` | The Blueprint for the pull request preview. The workflow replaces `__ARTIFACT_URL__` with the preview artifact URL. |
| `blueprint-local.json` | The Blueprint for a local preview. |
| `comment.md` | The pull request comment template. The workflow supplies `$PLAYGROUND_URL` and `$README_URL`. |

The descriptions in `setup.php` and `comment.md` name the sample products. Keep them in step.

## Run a preview locally

Use the Node.js version in `.nvmrc` and build the checkout with `pnpm run build`. Then, from the root of the checkout:

```bash
npx @wp-playground/cli@3.1.64 server \
  --blueprint=tests/playground/blueprint-local.json \
  --mount-before-install=.:/wordpress/wp-content/plugins/woocommerce-product-dependencies
```

Open the address it prints once it says "Ready!". The checkout is mounted, so a change to a PHP file shows on the next page load.

## Limits

- The preview installs the newest WooCommerce from WordPress.org, not the oldest version the plugin supports.
- The link in the comment stops working 14 days after the last build, when its artifact expires.
