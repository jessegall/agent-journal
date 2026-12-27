#!/bin/sh
# Starts one of the journal's PHP services with the address agents' containers reach the journal at.
set -eu

main() {
    wait_for find_journal || exit 1
    wait_for_database
    exec "$@"
}

# A new pod gets its network a moment after it starts. What does not answer in half a minute is not waited for any more.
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

# Waits for the database as long as it takes, since a service that ends without it is only started again. It says twice a
# minute what the database answers.
wait_for_database() {
    local tries=0 pause=1 answer
    until answer=$(reach_database); do
        # A line in the log of the container, which has no texts file.
        [ $((tries % 6)) -ne 0 ] || printf 'Waiting for the database: %s\n' "$answer" >&2
        tries=$((tries + 1))
        [ "$tries" -lt 6 ] || pause=5
        show_alive
        sleep "$pause"
    done
}

# Signs in, as a database that still starts up accepts a connection and refuses the sign-in. Prints what it answers.
reach_database() {
    php -r 'try {
        $place = sprintf("pgsql:host=%s;port=%s;dbname=%s;connect_timeout=3",
            getenv("DB_HOST"), getenv("DB_PORT"), getenv("DB_DATABASE"));
        new PDO($place, getenv("DB_USERNAME"), getenv("DB_PASSWORD"));
    } catch (PDOException $refusal) {
        echo strtok($refusal->getMessage(), "\n");
        exit(1);
    }'
}

# A worker counts as alive while it waits.
show_alive() {
    [ -z "${JOURNAL_WORKER_HEARTBEAT:-}" ] || touch "$JOURNAL_WORKER_HEARTBEAT"
}

main "$@"
