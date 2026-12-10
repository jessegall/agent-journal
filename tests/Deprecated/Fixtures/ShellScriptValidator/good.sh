#!/usr/bin/env bash
# Prints a greeting.

greet_user() {
    local name="$1"

    printf 'hello %s\n' "$name"
}

main() {
    local name="world"

    greet_user "$name"
}

main "$@"
