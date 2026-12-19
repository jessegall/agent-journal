#!/bin/sh
# A long-lived command that notes its start and takes a moment to end when it is stopped.
set -eu

main() {
    trap 'sleep 1; echo ended >> events; exit 0' TERM
    echo started >> events

    while true; do
        sleep 0.1
    done
}

main "$@"
