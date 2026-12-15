#!/bin/sh
# Draws a line of its own on the terminal.
set -eu

main() {
    printf '\033[1mHello\033[0m\n'
}

main "$@"
