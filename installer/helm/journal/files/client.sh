#!/bin/sh
# Starts one of the journal's PHP services with the address agents' containers reach the journal at.
set -eu

main() {
    wait_for find_journal || exit 1
    wait_for reach_database || true
    exec "$@"
}

# A new pod gets its network a moment after it starts. What does not answer in half a minute is not waited for any more:
# without its database a service starts as it is, and says itself what fails.
wait_for() {
    local tries=0
    until "$1"; do
        tries=$((tries + 1))
        [ "$tries" -lt 30 ] || return 1
        sleep 1
    done
}

find_journal() {
    JOURNAL_DOCKER_JOURNAL_ADDRESS=$(cat /run/journal-network/web 2> /dev/null || getent ahostsv4 web | sed -n '1s/ .*//p')
    export JOURNAL_DOCKER_JOURNAL_ADDRESS
    [ -n "$JOURNAL_DOCKER_JOURNAL_ADDRESS" ]
}

reach_database() {
    php -r 'exit(@fsockopen(getenv("DB_HOST"), (int) getenv("DB_PORT"), $code, $message, 1) === false ? 1 : 0);'
}

main "$@"
