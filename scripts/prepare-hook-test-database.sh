#!/usr/bin/env sh
# Creates the Postgres test databases of the agents' runs and of the journal's checkpoint runs, once each, as the
# postgres service's own user, so no credential is passed here.   sh scripts/prepare-hook-test-database.sh
set -eu

# shellcheck disable=SC1091
. "$(dirname "$0")/../resources/terminal/lib/texts.sh"

main() {
    local database
    for database in journal_hooks_test journal_hooks_test_checkpoint; do
        create_database "$database"
    done
}

create_database() {
    if [ "$(has_database "$1")" = "1" ]; then
        echo "$(print_text dev.database_exists database "$1")"
        return
    fi
    docker compose exec -T postgres sh -c "createdb -U \"\$POSTGRES_USER\" $1"
    echo "$(print_text dev.database_created database "$1")"
}

has_database() {
    docker compose exec -T postgres sh -c \
        "psql -U \"\$POSTGRES_USER\" -d postgres -tAc \"SELECT 1 FROM pg_database WHERE datname = '$1'\""
}

main "$@"
