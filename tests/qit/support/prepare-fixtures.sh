#!/usr/bin/env bash
set -euo pipefail

# Fetch the test gateway on the host so the test site can stay offline.
gateway=deploy/woocommerce-gateway-dummy.zip
mkdir -p deploy
curl -fsSL --max-time 60 \
	https://github.com/woocommerce/woocommerce-gateway-dummy/releases/download/2.0.0/woocommerce-gateway-dummy.zip \
	-o "$gateway"
printf '781b4d7031fc3f5acaad61ef542895248c8fab0407802d2996278b6a7722a802  %s\n' "$gateway" | shasum -a 256 -c
