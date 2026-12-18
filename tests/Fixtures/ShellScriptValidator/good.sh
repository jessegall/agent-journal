#!/usr/bin/env bash
# Prints a greeting.

greet_user() {
    local name="$1"

    printf 'hello %s\n' "$name"
}

greet_as_guest() {
    HOME=/tmp greet_user guest
    export GREETED=yes
}

main() {
    local name="world"

    greet_user "$name"
}

main "$@"
