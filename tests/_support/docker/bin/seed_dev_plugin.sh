#!/usr/bin/env bash
#
# Plugin-specific part of the development site seed: products for every dependency type,
# by product and by category, and a past order for the customer. Called by the shared
# seed-dev.sh after the store is set up.
#
set -euo pipefail

wp eval-file "$(dirname "$0")/seed_dependencies.php" --user=1
