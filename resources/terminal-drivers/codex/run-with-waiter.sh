#!/bin/sh
# Runs a driver with the waiter beside it, inside the display, so the waiter can have the display type a line.
# Usage: run-with-waiter.sh <driver> <chat folder> <command> [arguments...]
set -u

main() {
    local driver=$1 folder=$2
    shift 2
    sh "$(dirname "$0")/wait-for-work.sh" "$driver" "$folder" "${JOURNAL_PROJECT_ROOT:-}" > /dev/null 2>&1 &
    # The driver takes this process over, so the waiter ends with it.
    exec "$@"
}

main "$@"
