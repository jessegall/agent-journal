#!/bin/sh
# Runs a driver inside its own terminal with a login it reads as file 9: run-with-login.sh <file> <command> [arguments...]
# The file loses its name before the driver starts, so no folder shows it.
set -u

main() {
    exec 9< "$1" || exit 1
    rm -f -- "$1"
    shift
    exec "$@"
}

main "$@"
