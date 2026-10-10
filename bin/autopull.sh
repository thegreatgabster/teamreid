#!/usr/bin/env bash
# Deploy: pull main. launchd runs this every minute (config/com.teamreid.autopull.plist).
# Fast-forward only, so it never merges or overwrites anything edited on this Mac.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

# Someone is previewing a branch here — leave it alone.
[[ "$(git rev-parse --abbrev-ref HEAD)" == "main" ]] || exit 0

before="$(git rev-parse HEAD)"
git pull --ff-only --quiet
after="$(git rev-parse HEAD)"

if [[ "$before" != "$after" ]]; then
  echo "$(date '+%F %T') deployed $(git log -1 --format='%h %s')"
fi
