#!/bin/sh
# Prints what a rolling update rolls and, after a line with a dash, what it cannot.
set -eu

main() {
    . "$JOURNAL_TEST_SOURCE/scripts/lib/rolling-release.sh"
    echo "app $ROLLED_WHEN_CHANGED $WORKERS_BESIDE"
    echo -
    print_services_never_rolled
}

main "$@"
