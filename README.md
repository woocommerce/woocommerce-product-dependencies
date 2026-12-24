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

Use the Node.js version in `.nvmrc`, the pnpm version in `package.json`, PHP 8.4 and Composer 2. The plugin runs on PHP 7.4, but the coding standards tools in `tools/php-quality` need 8.4. The build, the PHP checks and the pre-commit hook need `jq`. Put WP-CLI on `PATH` to generate the POT file, install `zip` and `rsync` for packaging, and run Docker for the local sites.

```bash
nvm use
pnpm install --frozen-lockfile
composer install
composer --working-dir=tools/php-quality install
pnpm run build           # The admin script is not committed, so build before you use the plugin
pnpm run env:dev:start   # Local store at http://localhost:8888
pnpm run env:dev:seed    # Sample products for every kind of dependency
```

Commands, checks and the rules for changes are in [AGENTS.md](AGENTS.md). Test setup, the logins and the seeded products are in the [test guide](tests/README.md). To report a bug or send a change, see [CONTRIBUTING.md](.github/CONTRIBUTING.md). Report security issues as described in [SECURITY.md](SECURITY.md).

## Local CI (optional)

Local CI runs the spelling, PHP lint, isolated PHP test and JavaScript checks on your machine before a push, and GitHub Actions accepts the result. It needs the tools above and typos 1.51.1.

Install [gh-local-ci](https://github.com/woocommerce/gh-local-ci) with `gh extension install woocommerce/gh-local-ci`. `gh local-ci plan` shows the checks for your committed changes. Authorized contributors run `gh local-ci setup` to sign in and install the pre-push hook; `LOCAL_CI=0 git push` skips it once. Workflow changes run entirely in GitHub Actions, which also repeats 10% of the passing checks to compare results.

## Releasing

Two GitHub Actions workflows release the plugin to WordPress.org. Work on `trunk` continues during a release.

1. Check that everything to ship is merged with its change file in `changelog/`, and that an open [milestone](https://github.com/woocommerce/woocommerce-product-dependencies/milestones) is named after the version. `Start Release` stops without one.
2. Run [Start Release](https://github.com/woocommerce/woocommerce-product-dependencies/actions/workflows/release-start.yml) with the version and, if they change, the WordPress and WooCommerce "tested up to" versions. It opens a `release/X.Y.Z` pull request with the version bump, the compiled `changelog.txt` and the same entries in `readme.txt`. It comments on the pull request with the changelog compared to the milestone. Read that comment.
3. Review the pull request and wait for its checks, the release smoke test included. `Start Release` opens the next patch milestone: changes merged into `trunk` after the branch was cut belong there.
4. Run [Publish release](https://github.com/woocommerce/woocommerce-product-dependencies/actions/workflows/ci-release.yml) from `trunk` with the release branch: `gh workflow run ci-release.yml --ref trunk -f branch=release/X.Y.Z`. It tests, builds and tags the branch head, creates the GitHub release, deploys the tested ZIP to WordPress.org and waits until WordPress.org offers the version. Then it merges the pull request, closes the milestone and reports in `#team-somewherewarm-releases`.

The release doesn't publish the QIT test package, because the plugin isn't registered in QIT.

If `Start Release` fails part-way, its run summary says how to finish by hand. If `Publish release` fails, choose "Re-run failed jobs": a full re-run is refused once a run has pinned the release commit and ZIP.

* **The wait for WordPress.org timed out.** The release is in SVN by then. If WordPress.org is waiting for a release confirmation, confirm it from the email sent to the plugin committers, then re-run the failed jobs. The re-run finds the SVN tag and does not deploy again.
* **GitHub blocked the merge.** The version is deployed. Fix the cause and re-run the failed jobs once the checks pass. If the pull request head changed, finish the merge through the pull request.
* **The release needs source changes after it was tagged.** Coordinate before you start another run. Never alter the tag or ZIP of a version that reached WordPress.org: the deploy refuses an SVN tag that holds other files.

## Maintainers

The `@woocommerce/somewherewarm` team reviews changes. `.github/workflows/request-review.yml` asks it to review pull requests from outside, and `.github/CODEOWNERS` assigns workflow changes to it.

[CodeRabbit](https://docs.coderabbit.ai/platforms/github-com) reviews pull requests against the default branch once its GitHub App has access to this repository. `.coderabbit.yaml` holds its settings. Comment `@coderabbitai review` to ask for a review, or add `@coderabbitai ignore` to the pull request description to skip it.
