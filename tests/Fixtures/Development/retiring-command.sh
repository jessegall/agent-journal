#!/bin/sh
# Notes that it started, and ends once it is told to retire.
set -eu

main() {
    trap 'echo retired >> events; exit 0' USR1
    echo started >> events
    while :; do
        sleep 0.1
    done
}

main "$@"
