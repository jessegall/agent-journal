#!/bin/sh
# Shows a screen through the menu library.
set -eu

main() {
    run_one_screen "$1"
}

main "$@"
