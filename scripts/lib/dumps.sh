#!/bin/sh
# The dumps of the database an update makes in the backups folder. Sourced by update.sh.

# How many dumps stay.
DUMPS_KEPT=5

# The tables of shared links. Every dump has them without their rows, so a copy of the database never holds a link that
# opens.
DUMP_WITHOUT_LINKS="--exclude-table-data=public.artifact_links --exclude-table-data=public.artifact_link_lease \
--exclude-table-data=public.artifact_releases --exclude-table-data=public.artifact_release_screens \
--exclude-table-data=public.shared_links --exclude-table-data=public.shared_copies \
--exclude-table-data=public.journal_guest_links --exclude-table-data=public.journal_guest_requests \
--exclude-table-data=public.journal_guest_lines --exclude-table-data=public.journal_guest_lease"

# Packs the dump; one that cannot be packed stays as it is, as the update goes on with either.
pack_dump() {
    gzip -f -- "$1" 2> /dev/null || [ -f "$1" ]
}

# Removes the older dumps once an update ends: each is the whole database, also what its users deleted since.
clear_old_dumps() {
    local dump
    # shellcheck disable=SC2012
    ls -1t "$1"/*.sql "$1"/*.sql.gz 2> /dev/null | tail -n +$((DUMPS_KEPT + 1)) | while read -r dump; do
        rm -f -- "$dump"
    done
    return 0
}

# Makes the user of the program for hooks where it is missing, as on another machine: a dump holds what that user may do. An
# update of the tables gives it its password (app/Engine/Sessions/Models/Support/HookDatabaseUser.php).
add_hooks_user() {
    ask_postgres_in "${3:-}" "$1" "DO \$\$ BEGIN CREATE ROLE \"$2_hooks\"; EXCEPTION WHEN duplicate_object THEN NULL; END \$\$"
}

# Makes the users of the viewer of shared artifacts and of the guest program where they are missing, as a dump holds
# what they may do and own.
add_viewer_users() {
    local role made
    for role in artifact_viewer_owner artifact_viewer guest_chat_owner guest_chat; do
        made="DO \$\$ BEGIN CREATE ROLE $role; EXCEPTION WHEN duplicate_object THEN NULL; END \$\$"
        ask_postgres_in "${2:-}" "$1" "$made" || return 1
    done
}

# The statements that leave a restored database without any link, also when its dump still held some, and with a lease
# that ran out.
print_link_clearing() {
    cat << 'SQL'
DO $$ BEGIN
    IF to_regclass('public.artifact_link_lease') IS NOT NULL THEN
        TRUNCATE public.artifact_link_lease, public.artifact_release_screens, public.artifact_releases,
            public.artifact_links;
        INSERT INTO public.artifact_link_lease (id, leased_until, revision, created_at, updated_at)
            VALUES ('journal', now() - interval '1 second', 1, now(), now());
    END IF;
    IF to_regclass('public.journal_guests') IS NOT NULL THEN
        DELETE FROM public.inbox_members WHERE actor_id IN (SELECT actor_id FROM public.journal_guests);
        TRUNCATE public.journal_guest_links, public.journal_guest_requests, public.journal_guest_lines,
            public.journal_guest_lease;
    END IF;
    IF to_regclass('public.shared_links') IS NOT NULL THEN
        TRUNCATE public.shared_links, public.shared_copies;
    END IF;
    IF to_regclass('public.shared_link_lease') IS NOT NULL THEN
        TRUNCATE public.shared_link_lease;
    END IF;
END $$;
SQL
}

# Puts the database back as the dump holds it. The dump is read into a database of its own first, which then takes the
# place of the one that runs, so a dump that cannot be read changes nothing. What the update made stays as <name>_failed.
#   restore_dump <dump> <user> <database>
restore_dump() {
    local dump=$1 user=$2 database=$3
    case $dump in *.gz) gzip -t -- "$dump" || return 1 ;; esac
    ask_postgres "$user" "DROP DATABASE IF EXISTS \"${database}_restored\"" \
        "CREATE DATABASE \"${database}_restored\" TEMPLATE template0" || return 1
    add_hooks_user "$user" "$database" || return 1
    add_viewer_users "$user" || return 1
    print_dump "$dump" | docker compose exec -T postgres \
        psql -q -X -v ON_ERROR_STOP=1 -U "$user" -d "${database}_restored" > /dev/null || return 1
    print_link_clearing | docker compose exec -T postgres \
        psql -q -X -v ON_ERROR_STOP=1 -U "$user" -d "${database}_restored" > /dev/null || return 1
    ask_postgres "$user" "ALTER DATABASE \"$database\" ALLOW_CONNECTIONS false" \
        "SELECT pg_terminate_backend(pid, 10000) FROM pg_stat_activity WHERE datname = '$database'" \
        "DROP DATABASE IF EXISTS \"${database}_failed\"" \
        "ALTER DATABASE \"$database\" RENAME TO \"${database}_failed\"" \
        "ALTER DATABASE \"${database}_restored\" RENAME TO \"$database\"" && return 0
    # What runs must never be left without a database: whatever step failed, the one that ran takes connections again.
    ask_postgres "$user" "ALTER DATABASE \"${database}_failed\" RENAME TO \"$database\"" 2> /dev/null || :
    ask_postgres "$user" "ALTER DATABASE \"$database\" ALLOW_CONNECTIONS true" || :
    return 1
}

print_dump() {
    case $1 in
        *.gz) gzip -dc -- "$1" ;;
        *) cat -- "$1" ;;
    esac
}

# Runs each statement by itself, as Postgres makes and renames no database inside a transaction; stops at the first that
# fails.
ask_postgres() {
    ask_postgres_in "" "$@"
}

# What reaches such a container; the try of an extension names its own.
POSTGRES_CLIENT=docker

# The same in the Postgres of another container, or in the journal's own for none:
#   ask_postgres_in <container> <user> <statement>...
ask_postgres_in() {
    local container=$1 user=$2 statement
    shift 2
    for statement in "$@"; do
        if [ -n "$container" ]; then
            "$POSTGRES_CLIENT" exec -e PGOPTIONS=--client-min-messages=warning "$container" \
                psql -q -X -v ON_ERROR_STOP=1 -U "$user" -d postgres -c "$statement" < /dev/null > /dev/null || return 1
        else
            docker compose exec -T -e PGOPTIONS=--client-min-messages=warning postgres \
                psql -q -X -v ON_ERROR_STOP=1 -U "$user" -d postgres -c "$statement" < /dev/null > /dev/null || return 1
        fi
    done
}
