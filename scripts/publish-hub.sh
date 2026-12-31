#!/usr/bin/env bash
# Commits the built plugin to the `hub` branch and pushes it. Pelican's plugin
# hub reads that branch: it wants plugin.json at the root of the repository and
# makes a version of each commit, so only releases may reach it.
# Usage: publish-hub.sh <solidping-x.y.z.zip>. Needs git, jq and unzip.
set -euo pipefail

zipfile="$(cd "$(dirname "$1")" && pwd)/$(basename "$1")"
cd "$(dirname "$0")/.."

work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
unzip -q "$zipfile" -d "$work"
version="$(jq -r .version "$work/solidping/plugin.json")"

export GIT_INDEX_FILE="$work/index"
git --work-tree="$work/solidping" add -A --force .
tree="$(git write-tree)"

parent=()
if [ -n "$(git ls-remote --heads origin hub)" ]; then
  git fetch -q --depth=1 origin hub
  if [ "$(git rev-parse 'FETCH_HEAD^{tree}')" = "$tree" ]; then
    echo "hub already holds $version"
    exit 0
  fi
  parent=(-p "$(git rev-parse FETCH_HEAD)")
fi

commit="$(git commit-tree "$tree" "${parent[@]}" -m "chore(release): v$version")"
git push origin "$commit:refs/heads/hub"
