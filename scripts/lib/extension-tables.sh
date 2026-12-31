#!/bin/sh
# Puts the tables an extension made on the copy into the database of the journal, and takes them out again when the
# change fails later. Sourced by update.sh, beside extension-change.sh.

# Runs statements read from standard input in the journal's database, all or none.
run_on_journal() {
    run_in_database psql -q -X -v ON_ERROR_STOP=1 --single-transaction \
        -U "$(read_database_admin)" -d "$(read_database_name)" > /dev/null
}

# The names of a list as the values of a statement: 'a', 'b'
print_values() {
    local name between=
    while IFS= read -r name; do
        printf "%s'%s'" "$between" "$name"
        between=', '
    done < "$1"
}

# The names of a list in the public schema: public.a, public.b
print_qualified() {
    local name between=
    while IFS= read -r name; do
        printf '%spublic.%s' "$between" "$name"
        between=', '
    done < "$1"
}

# The tables of the list that the journal's database holds already: those of the version that runs, or of data kept at
# an uninstall, with those an update takes away.
list_kept_tables() {
    local work=$1 values
    cat "$work/change/tables" "$work/change/gones" > "$work/change/listed" || return 1
    values=$(print_values "$work/change/listed") || return 1
    [ -n "$values" ] || return 0
    run_in_database psql -q -X -tA -v ON_ERROR_STOP=1 \
        -U "$(read_database_admin)" -d "$(read_database_name)" \
        -c "SELECT tablename FROM pg_tables WHERE schemaname = 'public' AND tablename IN ($values)" < /dev/null
}

# The ordinary user that loads the dump of the copy: it may create in public and nothing else.
LOAD_USER=journal_extension_load
# Where the tables of kept data wait while their successors are loaded.
KEPT_SCHEMA=journal_extension_kept
# How long one statement of the load may take, in milliseconds.
LOAD_STATEMENT_MILLISECONDS=600000

# Step 10: the tables of the copy go in as a temporary ordinary user, all or none; then the journal's user takes them over
# with their rows in migrations. Tables of kept data move aside first and can come back.
load_extension_tables() {
    local work=$1 kept status=0
    [ -s "$work/change/migrations" ] || return 0
    kept=$(list_kept_tables "$work") || return 1
    printf '%s' "$kept" > "$work/change/kept" || return 1
    [ -z "$kept" ] || printf '\n' >> "$work/change/kept"
    : > "$work/change/loading"
    print_load_user "$work" | run_on_journal || return 1
    # A dump begins by lifting the time limits, which the load keeps.
    sed '1,/^CREATE/{/^SET [a-z_]*timeout = 0;$/d;}' "$work/change/tables.sql" > "$work/change/load.sql"
    run_stoppable run_in_database env "PGOPTIONS=-c statement_timeout=$LOAD_STATEMENT_MILLISECONDS" \
        psql -q -X -v ON_ERROR_STOP=1 --single-transaction -U "$LOAD_USER" -d "$(read_database_name)" \
        < "$work/change/load.sql" > /dev/null 2> "$work/load.log" || status=$?
    echo "$status" > "$work/load.log.status"
    print_log "$work/load.log" >&2
    [ "$status" -eq 0 ] || return 1
    print_takeover "$work" | run_on_journal
}

print_load_user() {
    local work=$1 name
    printf 'CREATE ROLE %s LOGIN;\n' "$LOAD_USER"
    printf 'GRANT USAGE, CREATE ON SCHEMA public TO %s;\n' "$LOAD_USER"
    # While it loads, only a superuser makes functions.
    printf 'REVOKE USAGE ON LANGUAGE sql, plpgsql FROM PUBLIC;\n'
    [ -s "$work/change/kept" ] || return 0
    printf 'CREATE SCHEMA IF NOT EXISTS %s;\n' "$KEPT_SCHEMA"
    while IFS= read -r name; do
        # A table that was left there is older than the one that comes now.
        printf 'DROP TABLE IF EXISTS %s.%s;\n' "$KEPT_SCHEMA" "$name"
        printf 'ALTER TABLE public.%s SET SCHEMA %s;\n' "$name" "$KEPT_SCHEMA"
    done < "$work/change/kept"
    # A sequence of a column went with its table; one that stands alone moves by itself.
    cat "$work/change/sequences" "$work/change/gones" | while IFS= read -r name; do
        printf 'DO $$ BEGIN IF EXISTS (SELECT FROM pg_sequences WHERE schemaname = %s AND sequencename = %s) THEN ' \
            "'public'" "'$name'"
        printf 'ALTER SEQUENCE public.%s SET SCHEMA %s; END IF; END $$;\n' "$name" "$KEPT_SCHEMA"
    done
}

# The journal's user takes what was loaded over, the rows of migrations go in and the temporary user goes.
print_takeover() {
    local work=$1 name between= owner
    owner=$(read_database_owner)
    while IFS= read -r name; do
        printf 'ALTER TABLE public.%s OWNER TO "%s";\n' "$name" "$owner"
    done < "$work/change/tables"
    while IFS= read -r name; do
        printf 'ALTER SEQUENCE public.%s OWNER TO "%s";\n' "$name" "$owner"
    done < "$work/change/sequences"
    printf 'INSERT INTO public.migrations (migration, batch) VALUES\n'
    while IFS= read -r name; do
        printf "%s('%s', (SELECT COALESCE(MAX(batch), 0) + 1 FROM public.migrations))" "$between" "$name"
        between=', '
    done < "$work/change/migrations"
    printf ';\n'
    print_load_user_removal
}

print_load_user_removal() {
    printf 'DO $$ BEGIN IF EXISTS (SELECT FROM pg_roles WHERE rolname = %s) THEN\n' "'$LOAD_USER'"
    printf '    DROP OWNED BY %s;\n    DROP ROLE %s;\n' "$LOAD_USER" "$LOAD_USER"
    printf 'END IF; END $$;\n'
    printf 'GRANT USAGE ON LANGUAGE sql, plpgsql TO PUBLIC;\n'
}

# Whether the takeover went through, which its rows in migrations show, as it was one transaction.
is_load_done() {
    local found
    found=$(run_in_database psql -q -X -tA -v ON_ERROR_STOP=1 \
        -U "$(read_database_admin)" -d "$(read_database_name)" \
        -c "SELECT count(*) FROM public.migrations WHERE migration IN ($(print_values "$1/change/migrations"))" \
        < /dev/null) || return 2
    [ "$found" != 0 ]
}

# Takes back whatever of the load is there: what the temporary user still owns, or what the journal's user took over, and
# then the kept tables return to their place.
undo_extension_tables() {
    local work=$1 status=0 name
    [ -f "$work/change/loading" ] || return 0
    is_load_done "$work" || status=$?
    [ "$status" -le 1 ] || return 1
    {
        printf "SELECT pg_terminate_backend(pid, 10000) FROM pg_stat_activity WHERE usename = '%s';\n" "$LOAD_USER"
        print_load_user_removal
        if [ "$status" -eq 0 ]; then
            [ ! -s "$work/change/tables" ] ||
                printf 'DROP TABLE IF EXISTS %s;\n' "$(print_qualified "$work/change/tables")"
            [ ! -s "$work/change/sequences" ] ||
                printf 'DROP SEQUENCE IF EXISTS %s;\n' "$(print_qualified "$work/change/sequences")"
            printf 'DELETE FROM public.migrations WHERE migration IN (%s);\n' \
                "$(print_values "$work/change/migrations")"
        fi
        if [ -s "$work/change/kept" ]; then
            while IFS= read -r name; do
                printf 'DO $$ BEGIN IF to_regclass(%s) IS NULL THEN ALTER TABLE IF EXISTS %s.%s SET SCHEMA public; ' \
                    "'public.$name'" "$KEPT_SCHEMA" "$name"
                printf 'END IF; END $$;\n'
            done < "$work/change/kept"
            cat "$work/change/sequences" "$work/change/gones" | while IFS= read -r name; do
                printf 'DO $$ BEGIN IF to_regclass(%s) IS NULL THEN ALTER SEQUENCE IF EXISTS %s.%s SET SCHEMA public; ' \
                    "'public.$name'" "$KEPT_SCHEMA" "$name"
                printf 'END IF; END $$;\n'
            done
            # The schema goes once nothing stands in it.
            printf 'DO $$ BEGIN IF NOT EXISTS (SELECT FROM pg_tables WHERE schemaname = %s) THEN ' "'$KEPT_SCHEMA'"
            printf 'DROP SCHEMA IF EXISTS %s; END IF; END $$;\n' "$KEPT_SCHEMA"
        fi
    } > "$work/change/undo.sql"
    run_on_journal < "$work/change/undo.sql"
}

# Once the new version holds, the tables that stood aside go, also what an earlier update left there.
drop_replaced_tables() {
    printf 'DROP SCHEMA IF EXISTS %s CASCADE;\n' "$KEPT_SCHEMA" | run_on_journal
}

# The list is kept with the version, so it can be deleted with the data later without the code of the extension. It
# stays on record until the journal noted it.
keep_extension_list() {
    local work=$1 version=$2
    # The names are plain words, so they split into arguments.
    # shellcheck disable=SC2046
    keep_record "tables-$version" journal:keep-extension-tables "$version" \
        $(cat "$work/change/tables" "$work/change/sequences")
    note_records
}
