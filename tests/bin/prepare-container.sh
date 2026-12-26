#!/bin/sh
# Makes this copy of the project ready to test in an agent's container: sh tests/bin/prepare-container.sh
# It installs the libraries and starts a Postgres, a Redis and the program for hooks in the Docker of the project, which
# answer on 127.0.0.1.
# Run it again after a pause: that Docker stops when nobody uses it.
set -eu

DATABASE=journal_hooks_test
UPLOADS=/tmp/journal-uploads-test

main() {
    cd "$(git rev-parse --show-toplevel)"
    docker info > /dev/null 2>&1 || fail "This container has no Docker. Switch on Docker for the project first."
    [ -f .env ] || write_environment
    start_container journal-test-postgres 5432 -e POSTGRES_HOST_AUTH_METHOD=trust -e POSTGRES_USER=journal \
        -e "POSTGRES_DB=$DATABASE" --tmpfs /var/lib/postgresql:rw \
        postgres:18-alpine -c fsync=off -c full_page_writes=off -c max_locks_per_transaction=512
    # The code rules keep what they read in it: once it is full, what was used longest ago goes first.
    start_container journal-test-redis 6379 redis:8-alpine redis-server --save '' --appendonly no \
        --maxmemory 400mb --maxmemory-policy allkeys-lru
    # The program that reads shell commands for the journal.
    docker build --tag journal-test-hooks --file .docker/hooks/Dockerfile .
    start_container journal-test-hooks 54711 --env SERVER_HOST=0.0.0.0 --env SERVER_PORT=54711 journal-test-hooks
    wait_for_postgres
    # Composer starts the journal once it has the libraries, which reads the database: so that one runs by now.
    [ -f vendor/autoload.php ] || composer install --no-interaction
    [ -f node_modules/.package-lock.json ] || npm ci
    grep -q '^APP_KEY=.' .env || php artisan key:generate --no-interaction
    echo "Ready. Test with: php vendor/bin/phpunit <path>"
}

# Starts the container on its port; one that stopped is started again, with an empty store.
start_container() {
    local name port
    name=$1
    port=$2
    shift 2
    [ "$(docker inspect --format '{{.State.Running}}' "$name" 2> /dev/null)" != true ] || return 0
    docker rm --force --volumes "$name" > /dev/null 2>&1 || true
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
    # Only a Redis named for it keeps the facts of the rule checks from run to run.
    echo "REDIS_SCAN_CACHE_HOST=127.0.0.1" >> .env
    # The journal keeps its uploads in /srv, where an agent may not write.
    echo "JOURNAL_UPLOADS_ROOT=$UPLOADS" >> .env
}

fail() {
    echo "$1" >&2
    exit 1
}

main "$@"
