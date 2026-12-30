#!/bin/sh
# Renews the services this project builds, from one checkout to the next, inside the test's own recorded Docker project.
set -eu

main() {
    cd "$HOME"
    . "$JOURNAL_TEST_SOURCE/scripts/lib/development-release.sh"
    renew_built_services "$1" "$2"
}

# The test holds nothing that signs in to GitHub.
read_github_key() { return 1; }

main "$HOME/releases/$NEW_COMMIT" "$HOME/releases/$OLD_COMMIT"
