#!/usr/bin/env bash
# Run this branch's tests against the base branch's application code.
#
# Usage: .claude/skills/verify/scripts/control.sh [--base <ref>] <test files or dirs> [pest options]
#
# Checks out the merge base with <ref> (default origin/main) detached, lays
# this branch's tests/ over it, runs Pest on the given files, then returns to
# the branch. A test that proves a behavior change goes red here and green on
# the branch; a regression test stays green here.
#
# Exit status: 0 = red (assertions
# failed on the base), 1 = green (expected for a regression claim; no proof of a change), 3 = errors
# (at least one test threw before its assertions), 2 = usage or setup problem.
#
# This swaps the working tree in place rather than using a git worktree: a
# worktree with a symlinked vendor/ would autoload the branch's app/, because
# Composer resolves paths from vendor's real location.
set -euo pipefail

base="origin/main"
if [[ "${1:-}" == "--base" ]]; then
    base="${2:?--base needs a ref, e.g. --base origin/my-parent-branch}"
    shift 2
fi
if [[ $# -eq 0 ]]; then
    awk 'NR > 1 && /^#/ { sub(/^# ?/, ""); print; next } NR > 1 { exit }' "$0"
    exit 2
fi

args=()
for arg in "$@"; do
    case "$arg" in
        --tia* | --retry)
            echo "control: $arg would mix cached branch results into the control; run without it." >&2
            exit 2
            ;;
        -*) args+=("$arg") ;;
        *)
            if [[ -e "$arg" ]]; then
                arg="$(cd "$(dirname "$arg")" && pwd)/$(basename "$arg")"
            fi
            args+=("$arg")
            ;;
    esac
done

cd "$(git rev-parse --show-toplevel)"

if [[ -n "$(git status --porcelain)" ]]; then
    echo "control: commit, stash or move your changes (untracked files too) first; the run swaps the working tree." >&2
    exit 2
fi

if [[ "$base" == origin/* ]]; then
    git fetch --quiet origin "${base#origin/}"
fi

branch="$(git symbolic-ref --quiet --short HEAD || git rev-parse HEAD)"
control="$(git merge-base "$base" HEAD)"

if ! git diff --quiet "$control" HEAD -- composer.lock package-lock.json; then
    echo "control: warning: dependencies differ from the base; the control runs on this branch's vendor/ and node_modules/." >&2
fi

pest_pid=""
restore() {
    if [[ -n "$pest_pid" ]] && kill -0 "$pest_pid" 2>/dev/null; then
        kill "$pest_pid" 2>/dev/null
        wait "$pest_pid" 2>/dev/null
    fi
    git checkout --quiet --force "$branch"
}
trap restore EXIT
trap 'exit 130' INT TERM

echo "control: if this run is killed, get back with: git checkout --force $branch"
git checkout --quiet --detach "$control"
git checkout --quiet "$branch" -- tests

echo "control: running on $(git rev-parse --short "$control") (merge base with $base) with tests from $branch"
set +e
vendor/bin/pest --compact "${args[@]}" &
pest_pid=$!
wait "$pest_pid"
status=$?
pest_pid=""
set -e

echo
case $status in
    0)
        echo "control: GREEN on the base. Expected for a regression claim (prove it with mutation instead); for a change claim, these tests don't prove it."
        exit 1
        ;;
    1)
        echo "control: RED on the base. Read the failures above: each should fail for the reason its claim names."
        exit 0
        ;;
    *)
        echo "control: ERRORS on the base (pest exit $status): at least one test threw before its assertions; others may have failed properly."
        echo "control: an error is a valid control only when the claim is that the thing is new (a class missing on the base). Read each failure."
        exit 3
        ;;
esac
