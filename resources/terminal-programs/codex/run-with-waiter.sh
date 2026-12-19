#!/bin/sh
# Runs a program with the waiter beside it, inside the display, so the waiter can have the display type a line.
# Usage: run-with-waiter.sh <program> <chat folder> <command> [arguments...]
set -u

main() {
    local program=$1 folder=$2
    shift 2
    sh "$(dirname "$0")/wait-for-work.sh" "$program" "$folder" > /dev/null 2>&1 &
    # The program takes this process over, so the waiter ends with it.
    exec "$@"
}

main "$@"
