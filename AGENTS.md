# AGENTS.md — WooCommerce Product Dependencies

The plugin stops the purchase of a product until the customer owns, or has in the cart, the products or categories it depends on. It is free, needs only WooCommerce, and ships on [WordPress.org](https://wordpress.org/plugins/woocommerce-product-dependencies/). One class does the work, `WC_Product_Dependencies`; `WC_Product_Dependencies()` returns its instance. Branch from `trunk` and merge by pull request. The plugin header sets the minimum WordPress, WooCommerce and PHP versions, so write PHP that runs on 7.4.

## Layout

- `woocommerce-product-dependencies.php`: the plugin header and `WC_Product_Dependencies`, with the hooks, the dependency checks and saving. Every hook stays on this class, so code that removes one keeps working.
- `includes/`: `WC_PD_Notices` builds the default notices, and `WC_PD_Helpers` the product and category names in notices and the tab. `WC_PD_Admin` in `includes/admin/` shows the Dependencies tab and reads the posted settings. The plugin does not call `WC_PD_Core_Compatibility`; other code may.
- `class-wc-pd-helpers.php` and `class-wc-pd-core-compatibility.php` at the root load the files in `includes/` from their old paths. Right after an update from 2.0.3, OPcache can still run the old main file, which stops with a fatal error without them.
- `src/js/wc-pd-writepanels.js` is the admin script. `pnpm run build` writes it to `assets/js/` with a minified copy, and the POT file to `languages/`, next to the committed Galician translation. Neither output is committed, so a checkout has no admin script until you build. The site loads the minified file unless `SCRIPT_DEBUG` is on. Never edit `assets/`.
- Storage: five product meta keys, listed under [contracts](#contracts-specific-to-woocommerce-product-dependencies). The plugin has no options, tables, scheduled actions, templates, REST routes or WP-CLI commands.

## Commands

Setup: `nvm use && pnpm install --frozen-lockfile && composer install && composer --working-dir=tools/php-quality install`. Every script is in `package.json` and `composer.json`. The ones you need most:

| Task | Command |
| --- | --- |
| Build the admin script and the POT file | `pnpm run build` |
| Build `deploy/woocommerce-product-dependencies.zip` | `pnpm run build:zip` |
| Lint PHP, JavaScript, `package.json` and Markdown | `pnpm run lint` |
| PHPStan | `pnpm run phpstan` |
| PHPUnit | `pnpm run test:php` |
| Browser tests | `pnpm run test:e2e:setup`, then `pnpm run test:e2e` |
| Development site | `pnpm run env:dev:start`, then `pnpm run env:dev:seed` |

Before you push, run `pnpm run lint`, `pnpm run phpstan` and the tests that cover the change. The PHP gate is `composer check:php`, which `pnpm run lint` runs; `pnpm run lint:php` only lists findings. The pre-commit hook checks staged PHP files the same way. Never skip it. Test setup is in the [test guide](tests/README.md).

What the scripts don't tell you:

- wp-env needs Docker and runs two sites: development on port 8888 and tests on port 8889. Both mount the checkout, so build first.
- Each worktree needs its own ports. Run `export WP_ENV_PORT=8890 WP_ENV_TESTS_PORT=8891` in every new shell before any command that starts or uses a site. Destroy the sites with the same ports exported before you remove the worktree.
- Browser tests run the packaged ZIP, not the checkout, on a third site that takes the tests port. Stop the tests site first, and run `test:e2e:setup` again after a plugin change.
- `phpcs.baseline` and `phpstan-baseline.neon` are empty. Fix a new finding; don't add it to a baseline.
- CI runs Plugin Check on the ZIP with warnings on. `config.woo.pluginCheck.ignoreCodes` hides accepted findings, new ones included, so keep it short. Its `trademarked_term` and `PrefixAllGlobals` codes stay: the plugin and hook names must not change.
- A draft pull request skips PHPUnit, the Package job, Plugin Check and E2E, and `Required checks` fails on purpose until the pull request is ready. The [Playground preview](tests/playground/README.md) is built and posted on drafts too.
- `--test-wc-version=`, `--test-wp-version=` or `--test-php-version=` in the subject of the head commit changes the versions CI tests.

## How a dependency is checked

- `add_to_cart_validation()` runs on `woocommerce_add_to_cart_validation` and blocks the product. `check_cart_items()` runs on `woocommerce_check_cart_items` at priority 1 and checks every cart item again, so an error notice stops checkout. Both call `evaluate_dependencies()`.
- The data is on the parent product only. `evaluate_dependencies()` finds the parent from a variation object but not from a variation ID, so pass the parent ID or the object.
- "Purchase" looks at the cart, "Ownership" at the past orders of a logged-in customer through `wc_customer_bought_product()`, and "Either" accepts both. A product never satisfies its own dependency in the cart.
- During "Order again", the items WooCommerce is about to add count as in the cart, for the add-to-cart check only.
- A product in a child category also counts for the parent category. In the cart, that holds only for a product with no dependencies of its own. Otherwise, restricted products could unlock each other.
- For a required category, a past order counts even if its product is no longer published.
- With several required products or categories, one is enough. The `wc_pd_dependency_relationship` filter can require all of them.
- A required product or category that no longer exists is ignored. If none is left, the product is not restricted.
- WordPress doesn't check the minimum WooCommerce version before an update, so the plugin can run on an older one. It then shows an admin notice and still checks the dependencies, or customers could buy restricted products. It adds no other hooks when WooCommerce is missing or older than 3.4, where saving a product would erase its required products and categories. Keep the guards for methods that older versions don't have, such as `is_viewable()`.

## Contracts specific to WooCommerce Product Dependencies

An update must never cause a fatal error, lose saved dependencies or make a restricted product purchasable.

**Product meta.** Dependencies are saved on the product (the parent, for variations). There is no migration and no stored plugin version: keep the keys, value shapes and defaults, and keep reading what older versions saved.

| Meta key | Value | When missing or empty |
| --- | --- | --- |
| `_tied_products` | Array of product and variation IDs | No product dependencies |
| `_tied_categories` | Array of `product_cat` term IDs | No category dependencies |
| `_dependency_selection_type` | `product_ids` or `category_ids`; only the chosen list is checked | `product_ids` |
| `_dependency_type` | `1` ownership, `2` purchase, `3` either; saved as a string | `3` |
| `_dependency_notice` | Custom notice, filtered by `wp_kses_post()` on save | The default notice |

Unknown selection and dependency types fall back to the same defaults. A list saved as text or a number, such as `12,34`, is read as IDs. Anything else that is not an array counts as an empty list.

`process_product_data()` deletes `_tied_products`, `_tied_categories` and `_dependency_notice` when their fields are missing from the product form. A change to the tab must keep submitting all its fields, or saving a product removes its restrictions. The two type keys change only when the posted value is an allowed one.

**Filters.**

- `wc_pd_dependency_relationship` (`'or'`, `$product`): return `'and'` to require every product or category.
- `wc_pd_pre_customer_bought_products` (`null`, `$customer_email`, `$user_id`, `$product_ids`): return an array of owned product IDs to replace the order lookup.

**PHP.**

- `WC_Product_Dependencies()` and `$GLOBALS['woocommerce_restricted_access']` hold the single instance. Both exist as soon as the plugin file loads.
- The public and protected members of every class, with the `DEPENDENCY_TYPE_*` constants and the public `$version`. Other code calls `evaluate_dependencies()` with a product or an ID, and unhooks the callbacks through the instance, so keep the callback names and priorities.
- Deprecated and without a caller here, but public: `init()`, `process_meta()`, `dependencies_product_data_panel_tab()`, `woo_tied_evaluate_access()`, `WC_PD_Helpers::format_product_title()` and both methods of `WC_PD_Core_Compatibility`.

**Admin.** The `wc-pd-writepanels` script handle, the `dependencies` product data tab with its `tied_products_data` panel, and the field names `tied_products`, `tied_categories`, `product_dependencies_dropdown`, `dependency_type` and `dependency_notice`.

**Text domain.** `woocommerce-product-dependencies`. WordPress.org translations depend on it and on the source strings, so a reworded string loses its translations.

**WooCommerce.** Dependencies are checked only through `woocommerce_add_to_cart_validation` and `woocommerce_check_cart_items`. The Store API runs both, which is how the block cart and checkout are covered. Verify that when you change either callback or raise the minimum WooCommerce version. Order lookups must go through `wc_customer_bought_product()`, which supports HPOS.

## Rules for every change

Updates land on live stores with years of data and other people's code attached. Anything reachable from outside the plugin is a contract: public and protected methods, hooks with their arguments and timing, templates and their variables, script and style handles, CSS classes, REST routes and schemas, and option, meta, table and scheduled action names.

- **Add, don't change.** Never rename or remove a contract in place. Add the new one, mark the old one `@deprecated` and keep both working. Retire hooks with `do_action_deprecated()` or `apply_filters_deprecated()`. Append hook arguments; never reorder or remove them. To rename a script or style handle, keep the old one as an alias that depends on the new one.
- **Types break callers.** Don't add parameter or return types, `strict_types`, `===` or a strict `instanceof` to code that has shipped: meta and options arrive as `''`, `false` and numeric strings. Never type the parameters of a hook callback or the return of a filter callback. Check the value in the body and pass on unchanged what you don't recognize.
- **Keep overridable methods running.** A fast path that skips a public or protected method switches off third-party subclasses.
- **A new method on an interface that others implement is breaking.** Put it on the concrete class or on a new interface.
- **Check what filters return** before you index it or pass it on, and fall back to a real default, not `0`, `''` or `[]`. `WP_Error` is truthy, so use `is_wp_error()`.
- **Guard optional APIs** with `method_exists()`, `function_exists()` or `class_exists()`. WooCommerce classes differ between the versions the plugin supports.
- **When you remove a filter for a moment,** check `has_filter()` first, then restore the same callback and priority, and only if you removed it.
- **Assume no context.** Code runs in admin, REST, CLI, cron and AJAX, where `$post`, the cart and the session may not exist. Multisite, subdirectory installs and a relocated `wp-content` must keep working: build paths and URLs with WordPress functions.
- **Stored data needs a migration** that existing sites reach: gated on the stored version with a new version key, safe to run twice, and batched when the data can be large. Read old and new formats until it finishes. The previous release must still run on migrated data. Never change a default on existing sites or rename a cron hook or scheduled action. An option or meta key you stop using stays in the database: keep reading it or migrate it.
- **Use core APIs:** CRUD objects and `wc_get_orders()` (direct order SQL breaks HPOS), `wc_get_template()`, Action Scheduler, `wp_remote_get()`, `wc_price()`. Look for an existing helper before you write one.
- **Security:** a capability check and a nonce on every state change, `$wpdb->prepare()` for SQL, `wp_unslash()` then sanitize on input, escape at output, a real `permission_callback` on REST routes, `wp_safe_redirect()`. No `unserialize()` on input, no secrets or personal data in logs.
- **Performance:** no unbounded queries, no queries in loops, no heavy work on `init` or `plugins_loaded`.
- **Tests:** cover the branches you add, including empty, error and old-format input. A test that still passes with the fix reverted proves nothing. Say what is untested rather than write a hollow test.
- **Strings:** translate what people see, ability labels and REST error messages included, with the plugin's text domain. Text that only developers or agents read (ability and schema descriptions, WP-CLI output, `_doing_it_wrong()` and deprecation notices) stays in English, without translation functions.
- **DocBlocks:** `@version x.x.x` on the docblock of any class, trait or interface you modify, `@since x.x.x` on new methods and hooks. `x.x.x` is literal: the release replaces it. CI checks it.
- **Scope:** change what the task needs. No drive-by refactors, renames or reformatting.

If a change touches a contract, say so in the pull request: what changed, who could depend on it, and why it is safe. If you can't tell, stop and ask.

## Admin UI and design system

New admin screens and changes to existing ones follow the WordPress Design System (WPDS), so merchants meet the same controls and patterns here as in WordPress and WooCommerce.

- Start from existing WordPress and WooCommerce patterns. In React screens, use `@wordpress/ui` or `@wordpress/components`. The [`@wordpress/ui` agent skill](https://github.com/WordPress/gutenberg/blob/trunk/packages/ui/skills/wp-package-ui/SKILL.md) ships with the package.
- On PHP screens, use standard WordPress admin markup and classes for controls, such as `button`, `form-table`, `notice` and `widefat`. Don't restyle core controls in plugin CSS. When you change a screen, remove the plugin rules that override core control styling.
- Keep any interim styling in a thin, separate layer that is easy to remove. Use WPDS design tokens once they are available. They are expected from WordPress 7.3, and their names may still change.
- When a shared component or pattern doesn't fit, say so and explain the fallback. Don't override the component without saying why.
- Check both appearance and behavior, and make sure the hooks other plugins use to add fields to the screen still work.
- References: [wordpress.org/design](https://wordpress.org/design), the [WordPress Storybook](https://wordpress.github.io/gutenberg/?path=/docs/introduction--page) and the [WooCommerce extension UX guidelines](https://developer.woocommerce.com/docs/extensions/ux-guidelines-extensions/).

## Changelog and release

- A user-visible change needs one change file in `changelog/`, committed with the pull request. `pnpm run changelog add` writes it and `pnpm run changelog:check` runs the check CI runs. CI reads commits, so an uncommitted file does not count.
- The file has `Significance: patch|minor|major`, `Type: add|fix|tweak|dev`, a blank line, then one line of text. The check rejects a second line: put extra detail in a `Comment:` header.
- CI, tooling and docs changes need no entry. The pull request gets the `no changelog` label instead.
- Never edit `changelog.txt` or the changelog in `readme.txt`. The release compiles the first from the change files and copies the new entries into the second.
- Releases run from the `Start Release` and `Publish release` workflows ([steps](README.md#releasing)). Never push to `trunk` or start a release yourself.

## Shared tooling

The workflows in `.github/workflows/` call pinned workflows in [`woocommerce/.github`](https://github.com/woocommerce/.github), and most `bin/` scripts are launchers for `@woocommerce/extension-tooling`. Change shared behavior there, not here. This repository owns:

- `config.woo` in `package.json`: capabilities, the PHP compatibility ruleset for the ZIP, Plugin Check settings, the paths the POT build skips, the version pattern, PHPUnit legs, E2E projects and the WordPress.org release target. `bash bin/woo-config.sh` validates it and prints it with defaults. Turn a capability on together with the suite it runs. `config.wp_org_slug` must equal `config.woo.release.wpOrgSlug`, or the WordPress.org deploy stops.
- `exclude.lst`: paths left out of the ZIP, one `zip -x` pattern per line. A leading `/` anchors a pattern at the plugin folder. Add every new development file or folder at the root to it, then check the ZIP contents.
- The data files the shared workflows and scripts read: `.github/paths-filter.yml`, `.github/product-filter.yml`, `.github/typos.toml`, `.github/local-ci.json`, and the PHPCS and PHPStan configs.
- The script names the workflows call: `build:zip`, `test:build`, `check:js`, `lint:md:docs`, `test:e2e`, `test:e2e:install`, `env:test:e2e:seed` and `wp-env:e2e` in `package.json`; `check:php`, `phpstan`, `test:php` and `test:php:isolated` in `composer.json`; `bin/install.sh` and `bin/e2e.sh`. Don't rename them.
- The workflow name "Test the build", because the Playground link contains it, and the file name, inputs and options of `manual-ci.yml`, because WooCommerce Core's pre-release test script starts it by file name. Keep them.
- The version number is in the plugin header, the `$version` property of `WC_Product_Dependencies`, `package.json` and the `Stable tag` in `readme.txt`. The release bumps them, so don't change them by hand.
- When you change the `@woocommerce/extension-tooling` version, update the version and SHA-512 in `bin/extension-tooling.sh` too. `pnpm run test:build` compares them.
- The schedules: Cron CI on Mondays, Cron QIT on Wednesdays, and Dependabot weekly for GitHub Actions, with security updates only for npm and Composer.
