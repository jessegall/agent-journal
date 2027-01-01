#!/bin/sh
# Prints what a rolling update compares to tell whether it has to hold requests, and what it says about the one that is
# named as changed.
set -eu

main() {
    . "$JOURNAL_TEST_SOURCE/scripts/lib/rolling-release.sh"
    are_files_alike() { compare "$2"; }
    is_defined_alike() { compare "$2"; }
    print_text() { echo "$*"; }
    keeps_held_services work || :
}

compare() {
    echo "compared $1"
    [ "$1" != "${JOURNAL_TEST_CHANGED:-}" ]
}

main "$@"
