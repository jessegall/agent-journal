#!/bin/sh
# Makes this copy of the project ready to test in an agent's container: sh tests/bin/prepare-container.sh
# It installs the libraries and starts a Postgres and a Redis in the Docker of the project, which answer on 127.0.0.1.
# Run it again after a pause: that Docker stops when nobody uses it.
set -eu

DATABASE=journal_hooks_test

main() {
    cd "$(git rev-parse --show-toplevel)"
    docker info > /dev/null 2>&1 || fail "This container has no Docker. Switch on Docker for the project first."
    [ -d vendor ] || composer install --no-interaction
    [ -d node_modules ] || npm ci
    [ -f .env ] || write_environment
    start_container journal-test-postgres 5432 -e POSTGRES_HOST_AUTH_METHOD=trust -e POSTGRES_USER=journal \
        -e "POSTGRES_DB=$DATABASE" --tmpfs /var/lib/postgresql:rw \
        postgres:18-alpine -c fsync=off -c full_page_writes=off -c max_locks_per_transaction=512
    start_container journal-test-redis 6379 redis:8-alpine
    wait_for_postgres
    echo "Ready. Test with: php vendor/bin/phpunit <path>"
}

# Starts the container on its port; one that stopped is started again, with an empty store.
start_container() {
    local name port
    name=$1
    port=$2
    shift 2
    [ "$(docker inspect --format '{{.State.Running}}' "$name" 2> /dev/null)" != true ] || return 0
    docker rm --force "$name" > /dev/null 2>&1 || true
    docker run --detach --name "$name" --publish "127.0.0.1:$port:$port" "$@" > /dev/null
}

wait_for_postgres() {
    local tries
    tries=0
    until docker exec journal-test-postgres pg_isready --quiet --host 127.0.0.1 --username journal; do
        tries=$((tries + 1))
        [ "$tries" -lt 60 ] || fail "Postgres did not start: read docker logs journal-test-postgres."
        sleep 1
    done
}

write_environment() {
    sed -e 's/^DB_HOST=.*/DB_HOST=127.0.0.1/' -e 's/^DB_USERNAME=.*/DB_USERNAME=journal/' \
        -e "s/^DB_DATABASE=.*/DB_DATABASE=$DATABASE/" -e 's/^DB_PASSWORD=.*/DB_PASSWORD=/' \
        -e 's/^REDIS_HOST=.*/REDIS_HOST=127.0.0.1/' .env.example > .env
    php artisan key:generate --no-interaction
}

fail() {
    echo "$1" >&2
    exit 1
}

main "$@"
