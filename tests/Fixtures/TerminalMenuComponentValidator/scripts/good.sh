#!/bin/sh
# Shows a screen through the menu library.
set -eu

main() {
    screen_run "$1"
}

main "$@"
