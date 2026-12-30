#!/bin/sh
# Brings the database to the tables of this release. Requests are held for migrations
# that the installed release cannot go on beside, and an update keeps them held through handover.
set -u

# The seconds the database gets to answer before the migrations give up, and the tries of one that lost it.
DATABASE_WAIT_SECONDS=${JOURNAL_DATABASE_WAIT_SECONDS:-240}
MIGRATION_TRIES=3

main() {
    local result=0
    wait_for_database || return 1
    if php artisan migrate:status --pending=1 > /dev/null 2>&1 ||
        php artisan journal:migrations-can-roll > /dev/null 2>&1; then
        migrate
        return $?
    fi

    hold_requests || return 1
    migrate || result=$?
    if [ "$result" -eq 0 ] && [ "${JOURNAL_HOLD_AFTER_MIGRATION:-}" = yes ]; then
        trap - EXIT
    fi
    return "$result"
}

# Waits until the database lets the migrator in, and says what it answered when it never did.
wait_for_database() {
    local deadline answer
    deadline=$(($(date +%s) + DATABASE_WAIT_SECONDS))
    until answer=$(reach_database); do
        [ "$(date +%s)" -lt "$deadline" ] || { printf 'The database did not answer: %s\n' "$answer" >&2; return 1; }
        sleep 3
    done
}

# Signs in once and prints what the database answers when it refuses.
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

# Runs the migrations, and again when they lost the database on the way or met a change of the running journal.
migrate() {
    local tries=1 result output
    while :; do
        result=0
        output=$(php artisan migrate --force --isolated 2>&1) || result=$?
        printf '%s\n' "$output"
        [ "$result" -ne 0 ] || return 0
        case $output in *'SQLSTATE[08'* | *'SQLSTATE[40'*) ;; *) return "$result" ;; esac
        [ "$tries" -lt "$MIGRATION_TRIES" ] && wait_for_database || return "$result"
        tries=$((tries + 1))
    done
}

# Holds requests and sets a fallback to open them when migration fails.
hold_requests() {
    trap 'php artisan up > /dev/null 2>&1' EXIT
    php artisan down > /dev/null
}

main "$@"
