#!/bin/sh

# Prepare a release: add the changes since the last one to CHANGELOG.md and
# commit it on a release branch. Pushes nothing. Needs git-cliff.
#
# Releases are named for the day they are made: vYYYY.MM.DD, then .2, .3 and
# so on. Merging the release pull request tags it and publishes it on GitHub.
#
# Usage: scripts/release.sh

set -eu
cd "$(dirname "$0")/.."

fail() { echo "$1" >&2; exit 1; }

command -v git-cliff >/dev/null || fail "git-cliff is required: cargo install git-cliff --locked"
[ "$(git branch --show-current)" = main ] || fail "Switch to main first"
[ -z "$(git status --porcelain)" ] || fail "Commit or stash your changes first"
git fetch --quiet --tags origin main
[ "$(git rev-parse HEAD)" = "$(git rev-parse origin/main)" ] || fail "main does not match origin/main"
# Without an earlier release, everything ever committed would count as new.
[ -n "$(git tag --list 'v[0-9]*')" ] || fail "No release tags found: tag the first release by hand"

today=v$(date +%Y.%m.%d)
tag=$today
number=1
while git rev-parse -q --verify "refs/tags/$tag" >/dev/null; do
    number=$((number + 1))
    tag=$today.$number
done

git cliff --unreleased --tag "$tag" | grep -q '^- ' || fail "Nothing to release"

git switch --quiet --create "release/$tag"
git cliff --unreleased --tag "$tag" --prepend CHANGELOG.md
git add CHANGELOG.md
git commit --quiet -m "chore(release): $tag"

git show --format='%h %s' HEAD
cat <<NEXT

Check it, then open the pull request:

  git push -u origin release/$tag
  gh pr create --base main --title "chore(release): $tag" --body "Adds the changelog for $tag."
NEXT
