#!/usr/bin/env bash
# Run this branch's tests against the base branch's application code.
#
# Usage: .claude/skills/verify/control.sh [--base <ref>] <test file or dir>... [-- <pest options>]
#
# Checks out <ref> (default origin/main) detached, lays this branch's tests/
# over it, runs Pest on the given files, then returns to the branch. A test
# that proves a claim goes red here and green on the branch.
set -euo pipefail

base="origin/main"
if [[ "${1:-}" == "--base" ]]; then
    base="$2"
    shift 2
fi
if [[ $# -eq 0 ]]; then
    sed -n '2,9p' "$0" | sed 's/^# \{0,1\}//'
    exit 2
fi

cd "$(git rev-parse --show-toplevel)"

if ! git diff --quiet || ! git diff --cached --quiet; then
    echo "control: commit or stash your changes first; the run swaps the working tree." >&2
    exit 2
fi

if [[ "$base" == origin/* ]]; then
    git fetch --quiet origin "${base#origin/}"
fi

branch="$(git symbolic-ref --quiet --short HEAD || git rev-parse HEAD)"

if ! git diff --quiet "$base" HEAD -- composer.lock package-lock.json; then
    echo "control: warning: dependencies differ from $base; the control runs on this branch's vendor/ and node_modules/." >&2
fi

restore() {
    git checkout --quiet --force "$branch"
}
trap restore EXIT

git checkout --quiet --detach "$base"
git checkout --quiet "$branch" -- tests

echo "control: running on $(git rev-parse --short "$base") ($base) with tests from $branch"
set +e
vendor/bin/pest --compact "$@"
status=$?
set -e

echo
if [[ $status -eq 0 ]]; then
    echo "control: GREEN on $base. These tests pass without the change, so they don't prove it."
    exit 1
fi
echo "control: RED on $base (pest exit $status). Read the failures above: each should fail for the reason its claim names, not a setup error."
