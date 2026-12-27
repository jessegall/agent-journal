#!/bin/sh
# Mocks getent on a walked installer's machine: every domain leads to the machine itself, or to the address in
# DOMAIN_ADDRESS when the walk's world says so.
set -eu

main() {
    local address=${DOMAIN_ADDRESS:-}
    [ -n "$address" ] || address=$(hostname -I | cut -d ' ' -f 1)
    printf '%s STREAM %s\n' "$address" "${2:-}"
}

main "$@"
