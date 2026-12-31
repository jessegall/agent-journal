#!/bin/sh
# Removes the retired dispatchers that ended, from the list in the test's home.
set -eu

main() {
    cd "$HOME"
    . "$JOURNAL_TEST_SOURCE/scripts/lib/rolling-release.sh"
    remove_drained_turns "$HOME/retired"
}

main "$@"
