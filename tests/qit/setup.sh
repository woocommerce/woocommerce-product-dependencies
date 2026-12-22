#!/usr/bin/env bash
set -euo pipefail

source ./provision.sh

# bin/link_plugins.js adds these to the browser test site only, so provision.sh doesn't have them.
cp "$package_dir/tests/_support/docker/mu-plugins/provision.php" wp-content/mu-plugins/provision.php
cp "$package_dir/tooling/e2e-log-marker.php" wp-content/mu-plugins/e2e-log-marker.php

if ! wp plugin is-active woocommerce-gateway-dummy; then
	wp plugin install "$package_dir/deploy/woocommerce-gateway-dummy.zip" --activate
fi

bash wp-content/woo-extension-tooling/provision-e2e-store.sh
