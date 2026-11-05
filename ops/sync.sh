#!/bin/bash
set -euo pipefail
export PATH=/usr/local/cpanel/3rdparty/lib/path-bin:/usr/local/bin:/usr/bin:/bin
repo="$(cd "$(dirname "$0")/.." && pwd)"
exec 9>"$repo/.sync.lock"
flock -n 9 || exit 0
cd "$repo"
git fetch --quiet origin main
latest=$(git rev-parse origin/main)
current=$(cat .deployed-commit 2>/dev/null || true)
if [ "$latest" != "$current" ]; then
  git merge --ff-only origin/main
  bash ops/deploy.sh
fi
