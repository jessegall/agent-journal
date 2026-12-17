#!/bin/sh
# Starts one of the journal's PHP services with the address agents' containers reach the journal at.
set -eu

main() {
    local address
    address=$(cat /run/journal-network/web)
    [ -n "$address" ] || exit 1
    export JOURNAL_DOCKER_JOURNAL_ADDRESS="$address"
    exec "$@"
}

main "$@"
