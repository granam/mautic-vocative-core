#!/usr/bin/env bash
# Packs the working tree as `git archive` packs a release (export-ignore applies), new and uncommitted files included,
# so E2E tests what users unzip. Usage: package.sh <output dir> <bundle name> <version>, in the directory of the plugin
set -o errexit -o nounset -o pipefail

mkdir -p "$1"
output_dir=$(realpath "$1")
bundle=$2
version=$3
repo_dir=$(git rev-parse --show-toplevel)

rm -rf "$output_dir/$bundle" "$output_dir/$bundle-$version.zip" "$output_dir/index"
export GIT_INDEX_FILE="$output_dir/index"
git -C "$repo_dir" read-tree HEAD # otherwise a committed file matching somebody's gitignore would be left out
git -C "$repo_dir" add --all
tree=$(git -C "$repo_dir" write-tree)
rm "$GIT_INDEX_FILE"

git -C "$repo_dir" archive --worktree-attributes --format=zip --prefix="$bundle/" \
    --output="$output_dir/$bundle-$version.zip" "$tree"
unzip -q "$output_dir/$bundle-$version.zip" -d "$output_dir"
