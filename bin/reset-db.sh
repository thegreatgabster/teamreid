#!/usr/bin/env bash
# Wipe the database. The next page load rebuilds it from db/migrations/.
# You don't need this to deploy — migrations apply themselves.
set -euo pipefail

DB="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/data/teamreid.sqlite"

read -r -p "Delete every post and vote in $DB? [y/N] " answer
[[ "$answer" == "y" ]] || { echo "Cancelled."; exit 1; }

rm -f "$DB" "$DB-wal" "$DB-shm"
echo "Wiped. Load the site to rebuild it."
