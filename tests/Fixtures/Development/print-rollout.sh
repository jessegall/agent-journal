#!/bin/sh
# Prints what a rolling update rolls and, after a line with a dash, what it cannot.
set -eu

main() {
    . "$JOURNAL_TEST_SOURCE/scripts/lib/rolling-release.sh"
    echo "app $ROLLED_WHEN_CHANGED $WORKERS_ROLLED_FIRST $WORKERS_ROLLED_LAST"
    echo -
    print_services_that_cannot_roll
}

main "$@"
