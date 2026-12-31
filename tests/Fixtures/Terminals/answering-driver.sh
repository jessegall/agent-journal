#!/bin/sh
# Stands in for a driver the user types to: it says the line it got.
set -u

main() {
    local line
    printf 'ready\n'
    until read -r line; do :; done
    printf 'got %s\n' "$line"
}

main
