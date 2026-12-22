# AGENTS.md — WooCommerce Product Dependencies

Guide for coding agents: repository contracts, daily development, and validation. Parent SWW workspace instructions remain authoritative.

## Project map

The plugin restricts the purchase of a product until the customer owns, or has in the cart, the products or categories it depends on. It is free, needs only WooCommerce, and is distributed on [WordPress.org](https://wordpress.org/plugins/woocommerce-product-dependencies/).

The plugin header sets the minimum WordPress and WooCommerce versions; read them there. The plugin needs PHP 7.4+, so keep syntax compatible with it. Use `nvm use` for the Node version pinned in `.nvmrc`; `package.json` records the Node requirement and the pinned pnpm version.

| Path | Purpose |
| --- | --- |
| `woocommerce-product-dependencies.php` | Plugin header and the `WC_Product_Dependencies` class: hooks, dependency checks and saving. All hooks stay on this class, so code that removes them keeps working. |
| `includes/class-wc-pd-notices.php` | `WC_PD_Notices`: builds the default notices for restricted products. |
| `includes/class-wc-pd-helpers.php` | `WC_PD_Helpers`: builds the product and category names shown in notices and the Dependencies tab. |
| `includes/class-wc-pd-core-compatibility.php` | `WC_PD_Core_Compatibility`: WooCommerce version checks. |
| `class-wc-pd-helpers.php`, `class-wc-pd-core-compatibility.php` | Load the files in `includes/` from their old paths. OPcache can still run the old main file right after an update from 2.0.3, and it stops with a fatal error without them. |
| `includes/admin/class-wc-pd-admin.php` | `WC_PD_Admin`: shows the Dependencies tab and reads the submitted settings. |
| `src/js/` | Admin script for the Dependencies tab. `pnpm run build` writes it to `assets/js/`, with a minified copy. `assets/` is not committed. |
| `languages/` | Committed Galician translation. `pnpm run build` generates the POT file, which is not committed. |
| `tests/_support/docker/bin/` | Seed scripts for the development site. |
| `tests/_support/docker/mu-plugins/` | Seeds the browser test site and switches it between classic and block checkout. |
| `tests/e2e/` | Playwright specs, fixture and configuration. |
| `tests/qit/` | Packages the browser tests for QIT. |
| `readme.txt` | WordPress.org listing. Releases add their changelog entries to it. |
| `tests/unit/`, `tests/isolated/` | PHPUnit tests with WordPress and WooCommerce, and tooling tests that need only Composer. |
| `changelog/` | Pending change files that Jetpack Changelogger compiles into `changelog.txt`. |

### How a dependency is checked

- `add_to_cart_validation()` runs on `woocommerce_add_to_cart_validation` and blocks the product. `check_cart_items()` runs on `woocommerce_check_cart_items` at priority 1 and checks every cart item again, so an error notice stops checkout. Both call `evaluate_dependencies()`.
- The data lives on the parent product only. `evaluate_dependencies()` finds the parent when it gets a variation object. It doesn't for a variation ID, so pass the parent ID or the object.
- "Purchase" looks at the cart, "Ownership" at past orders of logged-in customers through `wc_customer_bought_product()`, and "Either" accepts both. A product never satisfies its own dependency in the cart.
- A product in a child category also counts for the parent category. In the cart, that applies only if the product has no dependencies of its own. Otherwise, restricted products could unlock each other.
- With several required products or categories, one is enough. The `wc_pd_dependency_relationship` filter can require all of them.
- WordPress doesn't check the minimum WooCommerce version before an update, so the plugin can run on an older one. It then shows an admin notice and still checks the dependencies, or customers could buy restricted products. It adds no other hooks when WooCommerce is missing or older than 3.4, where saving a product would erase its required products and categories. Keep the guards for methods that older versions don't have, such as `is_viewable()`.

## Commands

Pass tool arguments to individual scripts, such as `pnpm run lint:php:syntax`.

```bash
nvm use
pnpm install --frozen-lockfile   # Also installs the pre-commit hook
composer install
composer --working-dir=tools/php-quality install   # For the PHPCS baseline and the pre-commit hook
pnpm run build        # Build the admin script, check text domains and generate the POT file
pnpm run build:zip    # Build, then package deploy/woocommerce-product-dependencies.zip
pnpm run watch:build  # Rebuild the admin script on change
pnpm run lint         # check:php, check:js and lint:md:docs
pnpm run phpstan      # PHPStan level 8, against phpstan-baseline.neon
pnpm run test         # test:php, test:php:isolated and test:build (build first)
```

- `check:php` checks PHP syntax and coding standards. `check:js` checks `package.json` and runs ESLint with Prettier; warnings fail it, and `pnpm run lint:js:fix` fixes what it can. `lint:md:docs` checks Markdown.
- PHPCS has no old findings left: `phpcs.baseline` is empty, and stays only because the shared scripts read it. Fix new findings instead of adding to it. `pnpm run lint:php` lists findings and `pnpm run lint:php:fix` fixes what it can.
- `pnpm run phpcompat` builds the ZIP and checks it against PHP 7.4 to 8.5 with `phpcs-compat.xml.dist`. CI does the same.
- CI runs Plugin Check on the ZIP, with warnings on. `config.woo.pluginCheck.ignoreCodes` hides findings that we accept, new ones included, so keep it short. The `trademarked_term` and `PrefixAllGlobals` codes stay: the plugin and hook names must not change.
- `phpstan-baseline.neon` is empty. Fix new findings instead of adding to it.
- Pull request CI (`.github/workflows/test-the-build.yml`) runs these checks, builds the ZIP, and checks spelling and workflow syntax. The package job, and the suites added later, run only when the pull request is ready for review, so `Required checks` always fails on a draft. The same workflow posts a "Test the build" comment with a [WordPress Playground preview](tests/playground/README.md) of the ZIP, on drafts too. Keep its name: the preview link contains it.
- Cron CI (`ci-cron.yml`, Mondays) runs the same checks plus the dependency advisory check. Cron QIT (`ci-cron-qit.yml`, Wednesdays) runs QIT on the pre-release versions, and skips while `config.woo.capabilities.qit` is off. The Test Runner (`manual-ci.yml`) runs chosen suites on chosen versions. WooCommerce Core's pre-release test script starts it by file name, so keep its name, inputs and options.
- `pnpm run audit:npm` and `pnpm run audit:composer` check the locked dependencies for high and critical advisories. Dependabot (`.github/dependabot.yml`) opens weekly pull requests for GitHub Actions, and security updates only for npm and Composer. `dependabot-auto-merge.yml` merges its security updates that score 5.0 or higher once the required checks pass; the rest wait for a person.
- The build needs WP-CLI 2.12.0 on `PATH` for the POT file, and `build:zip` needs `zip`. `pnpm run build:webpack` builds only the admin script.
- `exclude.lst` lists the paths that stay out of the ZIP, one `zip -x` wildcard per line. Add every new development file or folder at the root to it, and check the ZIP contents.
- Edit `src/js/wc-pd-writepanels.js` and run the build; don't edit files in `assets/`. A checkout has no admin script until you build it. The site loads the minified file unless `SCRIPT_DEBUG` is on.
- Run the [PHP tests](#php-tests) and [browser tests](#browser-tests) that cover a behavior change, try what they don't cover on the [development site](#wp-env), and say what you tested.

### wp-env

wp-env (requires Docker) runs two sites, each from its own config: the **development** site (`.wp-env.json`, `http://localhost:$WP_ENV_PORT/`, default 8888) for manual testing, and an unseeded **tests** site (`.wp-env.test.json`, `http://localhost:$WP_ENV_TESTS_PORT/`, default 8889). Both run the checkout with the latest stable WordPress and WooCommerce, so run `pnpm run build` first or the Dependencies tab has no script.

```bash
pnpm run env:dev:start     # Start the development site
pnpm run env:dev:seed      # Seed a browsable store (runs once)
pnpm run env:dev:reset     # Wipe the development site and seed it again
pnpm run env:dev:stop      # Stop its containers (preserves data)
pnpm run env:dev:destroy   # Remove its containers and data
pnpm run env:test:start    # Start the tests site
pnpm run env:test:stop     # Stop its containers (preserves data)
pnpm run env:test:destroy  # Remove its containers and data
```

`env:start`, `env:stop`, `env:restart` and `env:destroy` are short forms of the `env:dev:*` commands. `pnpm run wp-env:test <command>` runs a wp-env command against the tests site, for example `pnpm run wp-env:test run cli wp plugin list`.

- Logins: `admin` / `password`. The seed adds `customer` / `password`.
- The seed adds store settings, Dummy payments, shipping, tax, WooCommerce sample products and a "Restricted" category. That category holds one product for each dependency type, by product ("Membership" or "Day Pass") and by category ("Courses").
- The customer has a completed order for "Membership" and "Beginner Course", so the ownership and either rules pass for them. To see those rules block, use a guest or `admin`.
- Edit the seeded products in `tests/_support/docker/bin/seed_dependencies.php`.

Each worktree needs its own port pair. Export the ports in every new shell before any `env:*` command:

```bash
export WP_ENV_PORT=8890 WP_ENV_TESTS_PORT=8891
```

Before you remove a worktree, destroy both sites and the [browser test site](#browser-tests) with the same ports exported.

### Browser tests

Playwright runs the production ZIP on a third wp-env site, the browser test site. `bin/link_plugins.js` writes its config, `.wp-env.e2e.json`, from `.wp-env.test.json`. It uses the tests site's port, so stop the tests site first or export another `WP_ENV_TESTS_PORT`.

```bash
pnpm run test:e2e:install              # Install the browser (once)
pnpm run test:e2e:setup                # Package the plugin, then start, reset and seed the site
pnpm run test:e2e                      # Run every test; arguments go to `playwright test`
E2E_FILTER=<regex> pnpm run test:e2e   # Tests whose title matches
pnpm run test:e2e:reset                # Reset the database and seed it again
pnpm run test:e2e:with-env             # What CI runs: setup, the suite, then stop the site
pnpm run test:e2e:report               # Open the last HTML report
pnpm run wp-env:e2e destroy            # Remove the site and its data
```

- The site runs the packaged copy in `deploy/e2e-plugin/`, so run `test:e2e:setup` again after a plugin change. Set `E2E_PLUGIN_ZIP` to test a ZIP you already have.
- The `legacy` project uses the classic cart and checkout with Storefront, and `blocks` uses the block versions with Twenty Twenty-Five. `warnings` runs last and fails if the plugin logged a PHP warning.
- The specs cover the Dependencies tab, refused products, both ways to meet a dependency, and a required product removed before checkout. Keep the suite small; rule combinations belong in PHPUnit.
- `provision.php` in `tests/_support/docker/mu-plugins/` adds the products the specs use. Reset the site after you edit it.
- [`tests/qit`](tests/qit/README.md) runs the same specs on a QIT site. `config.woo.capabilities.qit` stays off until the plugin is registered in QIT and the repository has the QIT secrets, because the scheduled QIT runs would fail.

### PHP tests

PHPUnit runs the plugin with real WordPress and WooCommerce. Follow the [setup](README.md#php-tests) with a dedicated database: the installer drops and recreates it.

```bash
pnpm run test:php                                 # Orders stored as posts
WC_PD_TEST_ORDER_STORAGE=hpos pnpm run test:php   # Orders in HPOS tables, sync off
pnpm run test:php --filter ownership              # Tests whose name matches
pnpm run test:php:isolated                        # Changelog and version checks, no WordPress
```

To run the same suite in Docker, start the tests site with `pnpm run env:test:start`, then use `pnpm run test:php:env`. The first run installs WordPress and WooCommerce. Set `WC_ORDER_DATASTORE=hpos` for HPOS; `pnpm run test:php:env:help` lists the options.

- `tests/bootstrap.php` stops the run if the requested order storage isn't active.
- Extend `WC_PD_Test_Case` in `tests/framework/`. It starts every test as a guest with an empty cart. Use real products and orders, not mocks.
- `config.woo.phpunit.legs` in `package.json` lists the PHP, WordPress and WooCommerce versions for CI. The minimum leg reads its versions from the plugin header.

### Pre-commit hook

Husky runs lint-staged on commit. Staged PHP files get a syntax check, the PHPCS baseline check and the `@version x.x.x` check, and `composer.json` is validated. Never bypass it to force a commit through.

### Changelog

`changelog.txt` is **generated**. Never edit it by hand. Add release entries as change files in `changelog/`. [Jetpack Changelogger](https://github.com/Automattic/jetpack-changelogger) compiles them into `changelog.txt` at release time.

```bash
pnpm run changelog add          # Interactive: significance, type, and the entry
pnpm run changelog validate     # Check every change file under changelog/
pnpm run changelog:check        # What CI runs: this branch has a valid change file
```

`changelog:check` also counts a change file that is only staged or still untracked, and says
so in its listing. CI diffs commits, so an uncommitted change file is one CI will never see.

`changelog add` names the file after the current git branch. Commit it with the rest of the
pull request:

```text
Significance: patch
Type: fix

Count every product in a required category when checking past purchases.
```

| Field | Values | Notes |
| --- | --- | --- |
| `Significance` | `patch`, `minor`, `major` | Only `patch` may have an empty entry. Versions are set at release time, so this does not pick the next version. |
| `Type` | `add`, `fix`, `tweak`, `dev` | Becomes the `* Fix - ...` prefix in `changelog.txt`. Entries are grouped by type in that order. |
| Entry | One line | The shared check rejects multi-line entries. Put extra detail in a `Comment:` header instead, which is not compiled into `changelog.txt`. |

The `Check changelog` CI job requires a change file unless the pull request has the **`no changelog`** label, which applies to changes that need no entry (CI, tooling, docs). The job still validates any change file added by a labeled pull request. Release branches and Dependabot pull requests skip the check.

Composer installs `woocommerce/extension-changelogger` as a development dependency. The plugin configures the formatter under `extra.changelogger` in `composer.json`.

## Admin UI and design system

New admin screens and changes to existing ones follow the WordPress Design System (WPDS), so merchants meet the same controls and patterns here as in WordPress and WooCommerce.

- Start from existing WordPress and WooCommerce patterns. In React screens, use `@wordpress/ui` or `@wordpress/components`. The [`@wordpress/ui` agent skill](https://github.com/WordPress/gutenberg/blob/trunk/packages/ui/skills/wp-package-ui/SKILL.md) ships with the package.
- On PHP screens, use standard WordPress admin markup and classes for controls, such as `button`, `form-table`, `notice` and `widefat`. Don't restyle core controls in plugin CSS. When you change a screen, remove the plugin rules that override core control styling.
- Keep any interim styling in a thin, separate layer that is easy to remove. Use WPDS design tokens once they are available. They are expected from WordPress 7.3, and their names may still change.
- When a shared component or pattern doesn't fit, say so and explain the fallback. Don't override the component without saying why.
- Check both appearance and behavior, and make sure the hooks other plugins use to add fields to the screen still work.
- References: [wordpress.org/design](https://wordpress.org/design), the [WordPress Storybook](https://wordpress.github.io/gutenberg/?path=/docs/introduction--page) and the [WooCommerce extension UX guidelines](https://developer.woocommerce.com/docs/extensions/ux-guidelines-extensions/).

## Shared tooling

The scripts in `bin/` and the caller workflows in `.github/workflows/` are shared across the extension repositories. Keep them in sync with the other callers. The following vary by extension.

- `package.json` `config.woo`. The [packaged schema](https://github.com/woocommerce/woocommerce/blob/ab5dbabc83be66f4e1c338c0c240a348ad2f8dcb/packages/js/extension-tooling/bin/woo-config.schema.json) documents every key. Run `bash bin/woo-config.sh` to validate the configuration and print it with defaults applied. Here it holds the ruleset for the PHP compatibility check of the ZIP, the Plugin Check settings, the paths the POT build skips, the capabilities, the version string in `versionPatterns`, and the WordPress.org release target with its `readme.txt` changelog. Turn a capability on together with the suite it runs.
- The data files the shared files read: `exclude.lst`, `.github/paths-filter.yml`, `.github/product-filter.yml`, `.github/typos.toml`, and the PHPCS and PHPStan configs.
- The version number appears in the plugin header, the `$version` property of `WC_Product_Dependencies`, `package.json` and the `Stable tag` in `readme.txt`. The release tools bump them, so don't change them by hand.
- When you change the `@woocommerce/extension-tooling` version, update the version and SHA-512 in `bin/extension-tooling.sh` too.

## Repository compatibility contracts

The plugin runs on thousands of stores. Updates must not cause a fatal error, lose saved dependencies, or make restricted products purchasable. Apply the shared compatibility rules below to every exposed surface.

**Saved product meta.** The dependencies of a product are stored on the product (the parent, for variations). There is no migration and no stored plugin version. Keep the keys, value shapes and defaults, and keep reading values saved by older versions.

| Meta key | Value | When missing or empty |
| --- | --- | --- |
| `_tied_products` | Array of product and variation IDs | No product dependencies |
| `_tied_categories` | Array of `product_cat` term IDs | No category dependencies |
| `_dependency_selection_type` | `product_ids` or `category_ids`; only the chosen list is checked | `product_ids` |
| `_dependency_type` | `1` ownership, `2` purchase, `3` either; saved as a string | `3` |
| `_dependency_notice` | Custom notice, filtered by `wp_kses_post()` on save | The default notice |

Unknown selection types and dependency types also fall back to these defaults. The two ID lists are not checked on read: a non-empty value that isn't an array is a fatal error on PHP 8.

`process_product_data()` deletes `_tied_products`, `_tied_categories` and `_dependency_notice` when their fields are missing from the product form. A change to the tab must keep submitting all its fields, or saving a product removes its restrictions.

**Hooks this plugin fires.**

- `wc_pd_dependency_relationship` (`'or'`, `$product`): return `'and'` to require every product or category.
- `wc_pd_pre_customer_bought_products` (`null`, `$customer_email`, `$user_id`, `$product_ids`): return an array of owned product IDs to replace the order lookup.

**PHP surface.**

- The global function `WC_Product_Dependencies()` and `$GLOBALS['woocommerce_restricted_access']`, kept for code written for 1.0. Both hold the single `WC_Product_Dependencies` instance, and both exist as soon as the plugin file loads.
- The `WC_Product_Dependencies`, `WC_PD_Helpers` and `WC_PD_Core_Compatibility` classes: their public and protected members, including the `DEPENDENCY_TYPE_*` constants and the public `$version`. Other code can call `evaluate_dependencies()` with a product or an ID, and unhook the callbacks through the instance, so keep the callback names and priorities.
- `init()`, `process_meta()`, `dependencies_product_data_panel_tab()` and the deprecated `woo_tied_evaluate_access()` have no caller in this plugin, but they are public.

**Admin surface.** The `wc-pd-writepanels` script handle, the `dependencies` product data tab with its `tied_products_data` panel, and the field names `tied_products`, `tied_categories`, `product_dependencies_dropdown`, `dependency_type` and `dependency_notice`.

**Text domain.** `woocommerce-product-dependencies`. WordPress.org translations depend on it and on the source strings, so a reworded string loses its translations.

**As a consumer of WooCommerce.** Dependencies are checked only through `woocommerce_add_to_cart_validation` and `woocommerce_check_cart_items`. The Store API runs both, which is how the block cart and checkout are covered. Verify that behavior when you change either callback or raise the minimum WooCommerce version. Order lookups must go through `wc_customer_bought_product()`, which supports HPOS.

## Shared implementation safeguards

These safeguards complement the repository-specific guidance. In the SWW workspace, the parent `AGENTS.md` remains authoritative for approvals, GitHub writes, and Linear workflow. Local instructions do not relax it.

### Compatibility and extension contracts

- Preserve existing public classes, interfaces, functions, methods, constants, signatures, hooks, hook timing, CSS classes, externally consumed file paths, templates, saved markup, and persisted formats. Assume unseen consumers in extensions, themes, and merchant snippets. Treat changes to any exposed surface as high-risk: state what changes, who could consume it, and why it is safe or how consumers can migrate in the PR description. When in doubt, assume the surface is exposed. If that impact cannot be established, stop and flag it for review before changing it.
- Deprecate instead of removing or renaming a public contract in place. Mark the old symbol `@deprecated` and keep it working alongside its replacement for a migration window. Append hook arguments; do not remove or reorder existing ones, or change when or whether a hook fires without assessing consumers. Retire hooks through `do_action_deprecated()` or `apply_filters_deprecated()`.
- Adding a required interface method breaks existing implementers and must be flagged explicitly. Prefer a compatible concrete-class addition, a separate interface, or a default implementation in an existing abstract base where that fits the extension contract. Removing an interface requirement does not make an implementation's extra method invalid, but it changes the contract available to consumers. Assess both callers and implementers.
- Public and protected overrides are contracts, including whether they run. A fast path that skips an overridable method can disable third-party behavior without changing a signature. Preserve those calls or treat the change as breaking.
- Adding or tightening parameter/return types can reject previously accepted values or break subclasses. Check actual inputs, including `null`, `false`, empty values from metadata, and numeric-string IDs; PHP still coerces some scalar values in weak mode. Adding `declare(strict_types=1)` changes scalar checks on calls made from that file. Tightening a comparison to `===` or adding a strict `instanceof` check can also reject values that shipped code accepted.
- Do not add parameter or return types to filter callbacks, or parameter types to action callbacks. Validate values in the body before passing them to typed code. A filter must preserve an unexpected value unchanged rather than discard another extension's customization. Action return values are ignored.
- Registered script/style handles are public contracts, including handles registered incidentally. Preserve old handles during renames as aliases depending on the new handle; do not load the same file twice.
- Guard global and lifecycle dependencies in admin, REST, CLI, cron, AJAX, webhook, and frontend contexts. Do not assume `$post`, `$wp_query`, a session, or a cart exists. Use `function_exists()` / `class_exists()` for optional symbols, `isset()` for variables, and `did_action()` for lifecycle state. Verify that `WC()` and the required component are initialized before dereferencing them.
- Account for multisite storage: site versus network options (`get_option()` / `get_site_option()`), per-site tables, roles, capabilities, and upload paths. For changes that read or write site state, state whether multisite behavior was verified and report when it was not tested.
- Support subdirectory installs, relocated `wp-content`, and reverse proxies. Derive paths and URLs with WordPress APIs such as `plugins_url()`, `plugin_dir_path()`, and `wp_upload_dir()`; preserve the distinction between `home_url()` and `site_url()`.

### Upgrades and persistent data

When a change introduces or alters persistent state:

- Add a stored version and a version-gated migration reachable by existing installs. Fresh-install setup alone is insufficient. Never edit or reuse an already-shipped migration version.
- Make migrations idempotent and batch large updates, using Action Scheduler where appropriate. New code must read both old and new formats until the migration completes, including requests before cron runs. A synchronous update over an unbounded table can time out on a large store.
- Preserve compatibility with the previous release after migration so rolling back does not fatal or corrupt data. Retain readable old formats for a transition period.
- Do not silently change defaults for existing stores; gate new defaults to new installs.
- Preserve cron/action names with queued jobs and stored option/meta keys, or provide a migration and transition path. Do not assume removing code removes stored data; keep its read path or clean it up through a migration that preserves rollback compatibility.

### Core APIs, security, and defensive coding

Use WordPress/WooCommerce APIs and existing repository abstractions before adding helpers. Hand-written replacements can lose HPOS compatibility, filters, caching, and theme overrides.

| Instead of | Use |
| --- | --- |
| `curl_*` or `file_get_contents()` on a URL | `wp_remote_get()`, `wp_remote_post()` |
| Hand-built database queries | `wc_get_orders()`, `wc_get_products()`, `WP_Query`; use `$wpdb->prepare()` when direct SQL is required |
| Direct product or order metadata reads | The relevant WooCommerce CRUD getters and data stores |
| Manual price, decimal, or date formatting | `wc_price()`, `wc_format_decimal()`, `wc_get_price_to_display()`, `date_i18n()` |
| Ad-hoc statics or options used as a cache | Transients, `wp_cache_*`, `WC_Cache_Helper` |
| Custom `wp_cron` plumbing | Action Scheduler |
| Custom regex or `strip_tags()` sanitizing | `wc_clean()`, `sanitize_text_field()`, `wp_kses_post()`, `absint()` |

Build on existing extension points such as `WC_Data`, `WC_Data_Store_WP`, `WC_Settings_Page`, `WC_Integration`, `WC_Email`, `WP_List_Table`, and `WP_REST_Controller`, or the repository's own base classes. Check existing helpers before adding a parallel implementation.

- Validate filter results before indexing or passing them to typed APIs, including filterable WooCommerce helpers such as `wc_get_image_size()`. Use a meaningful supported default; an arbitrary `0`, `''`, or `[]` can break image dimensions, prices, or quantities.
- Check optional methods with `method_exists()` and optional functions/classes with `function_exists()` / `class_exists()` across supported versions. Branch on `is_wp_error()` explicitly; `WP_Error` is truthy. Handle or propagate a returned error rather than silently discarding it. Validate array/object shapes before accessing keys that may be absent; use `isset()` or `array_key_exists()` as appropriate when `null` is meaningful.
- Before changing filter registrations, inspect `has_filter()` and retain the callback and priority. Restore only state this operation changed; cleanup must not remove registrations owned by the caller or restore state on a path that never changed it.
- Require authorization/capability checks such as `current_user_can()` for state changes and appropriate nonce checks (`check_admin_referer()`, `check_ajax_referer()`, `wp_verify_nonce()`) for cookie-authenticated requests. Admin location alone is not protection. REST routes need a real `permission_callback`, never `__return_true` on a write, plus argument `validate_callback` / `sanitize_callback` definitions.
- Apply `wp_unslash()` to slash-escaped WordPress input, such as `$_GET`, `$_POST`, and `$_REQUEST`, before sanitizing with the appropriate API. Do not unslash already-decoded REST/JSON values again. Escape at output for its context (`esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()`); escaping at assignment before concatenation does not protect the final output. Prepare interpolated SQL with `$wpdb->prepare()`; `%i` supports identifiers on WordPress 6.2+, and identifiers still need an allowlist where appropriate.
- Do not pass untrusted input to raw `unserialize()` or allow untrusted objects to be instantiated; use an existing safe decoder where the format requires one. Do not evaluate input as code, construct callables from user input, or allow unrestricted uploads. Use `wp_safe_redirect()` for user-influenced redirects and keep secrets and personal data out of source and logs.
- Avoid unbounded queries/updates, repeated queries in loops, `'posts_per_page' => -1` on unbounded sets, and `meta_query` on an unindexed key over a large table. Keep expensive work off unconditional `init` / `plugins_loaded` paths when it belongs behind a condition, cache, or admin guard. Reuse existing caches, invalidate them on writes, and batch expensive work with a bounded memory footprint.

### Validation and change scope

- Keep changes focused; preserve existing conventions and supported runtimes. Edit the actual source files, not generated output, using the repository's asset map.
- For behavior fixes, reproduce the failure at the relevant test layer and verify the result. Cover the happy path and boundary/error inputs, `null` / `false` / empty values, filtered values, existing data, and affected integrations. Give migrations, capability/nonce checks, and price/quantity calculations particular attention because silent failures are costly.
- Extend an existing test instead of adding a near-duplicate. Use meaningful assertions: a test that only repeats a mock's configured return value, or still passes when the fix is reverted, does not establish the fix. If the repository has no fixture for a layer, report it as untested instead of writing a hollow test.
- Use the repository's existing test frameworks. Run checks appropriate to the changed files and report failures, skipped checks, and untested layers accurately. Documentation changes need command/path and formatting verification, not invented runtime tests.
- Use isolated worktrees and environment ports where the repository supports them. Follow Linear-generated branch names when working from an issue. Keep commits small and stage only intended paths; never bypass hooks to force a commit through.
- Follow the current PR template. Changelog exemptions and milestone automation differ by repository: describe the actual workflow and missing automation rather than inventing checkboxes, changing labels without authorization, or claiming checks passed.

## Contribution and tooling notes

- Development happens on `trunk`. Open pull requests against it.
- Follow the parent SWW instructions for Git/Linear work and the repository's `.github/PULL_REQUEST_TEMPLATE.md`. Use the global authenticated `gh` CLI for GitHub operations; commit, push, and draft-PR creation each need their own authorization.
- **Changelog.** Run `pnpm run changelog add` and commit the file it creates under `changelog/` for a change that needs an entry. Label tooling, CI, and docs PRs that need no entry `no changelog`. See [Changelog](#changelog).
- Releases are started from `trunk` via the `Start Release` GitHub Actions workflow (`release-start.yml`). It needs an open milestone named after the version. It bumps versions, compiles `changelog/` into `changelog.txt` and copies the release's entries into the `readme.txt` changelog on a `release/X.Y.Z` branch, then opens a release PR against `trunk`. Run `Publish release` (`ci-release.yml`) from `trunk` with the release branch as input. It builds the ZIP, tags the release, deploys that ZIP to WordPress.org through `woocommerce/woo-product-deploy` (`config.woo.release.wpOrgSlug` in `package.json` names the plugin slug; keep `config.wp_org_slug` equal, since the action reads that one), merges the release PR and closes the milestone. It doesn't publish the QIT test package, because the plugin isn't registered in QIT. Building a ZIP does not authorize starting a release.
- **Set `@version x.x.x` on the class docblock** when modifying a class, trait, or interface. The release bump replaces `x.x.x` with the released version. The pre-commit hook enforces it.
- **i18n for agents and developers:** Strings that only AI agents or developers read stay in English, without translation functions: ability descriptions, `input_schema` and `output_schema` descriptions, errors only an ability returns, WP-CLI output, `_doing_it_wrong()` and deprecation notices, and REST and Store API schema descriptions. Ability labels and anything people can see in a UI, including REST and Store API error messages, stay translated.
