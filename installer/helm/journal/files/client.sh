#!/bin/sh
# Starts one of the journal's PHP services with the address agents' containers reach the journal at.
set -eu

main() {
    local address
    address=$(cat /run/journal-network/web 2> /dev/null || getent ahostsv4 web | sed -n '1s/ .*//p')
    [ -n "$address" ] || exit 1
    export JOURNAL_DOCKER_JOURNAL_ADDRESS="$address"
    wait_for_database
    exec "$@"
}

# The database lets a new pod in a moment after it starts, once the cluster knows its address. Without an answer in half
# a minute the service starts as it is, and says itself what fails.
wait_for_database() {
    local tries=0
    until reach_database; do
        tries=$((tries + 1))
        [ "$tries" -lt 30 ] || return 0
        sleep 1
    done
}

reach_database() {
    php -r 'exit(@fsockopen(getenv("DB_HOST"), (int) getenv("DB_PORT"), $code, $message, 1) === false ? 1 : 0);'
}

main "$@"
