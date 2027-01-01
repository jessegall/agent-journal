#!/bin/sh
# The try of an extension on a copy of the database: a Postgres of its own with no network, and the new image in that
# same network space, so the two share a loopback and nothing else. Sourced by update.sh, beside extension-change.sh.

# How long the Postgres of the copy may take to answer.
COPY_START_SECONDS=120
# The most bytes kept of what the databases of the copy hold, and of the dump of the tables of an extension.
MOST_SNAPSHOT_BYTES=8388608
MOST_DUMP_BYTES=1073741824

# The superuser of the copy, who works on its tables only before the extension's code runs. Only this script has its
# password.
COPY_ADMIN=journal_copy_admin
# Who compares the copy afterwards: it reads what every user may read, and the list of migrations.
COPY_LOOK=journal_copy_look
# The containers of a try may stand in k3s, so dumps.sh reaches them the same way.
POSTGRES_CLIENT=try_docker

# Whether the Postgres of the copy takes connections over the network, which it only does once it is set up.
is_copy_ready() {
    try_docker exec "$(print_try_name db)" pg_isready -q -h 127.0.0.1 -U "$COPY_ADMIN" > /dev/null 2>&1
}

# Runs one statement after another in the copy as its superuser: ask_copy <statement>...
ask_copy() {
    ask_postgres_in "$(print_try_name db)" "$COPY_ADMIN" "$@"
}

# The image the database of the journal runs on.
print_database_image() {
    if runs_in_cluster .; then
        kubectl --request-timeout=15s -n "$(print_journal_namespace .)" get statefulset postgres \
            -o 'jsonpath={.spec.template.spec.containers[0].image}'
    else
        docker compose config | sed -n '/^  postgres:$/,/^  [a-zA-Z]/s/^    image: //p'
    fi
}

# Makes the database of the copy and loads the backup into it. The journal's user there is an ordinary
# one that owns the databases: start_copy <work> <backup>
start_copy() {
    local work=$1 backup=$2 user database image waited=0
    user=$(read_database_owner)
    database=$(read_database_name)
    image=$(print_database_image)
    case $backup in *.gz) gzip -t -- "$backup" || return 1 ;; esac
    remove_try_containers
    random_hex 16 > "$work/change/admin-password"
    random_hex 16 > "$work/change/password"
    # The extension shares the loopback, so a connection over it has to give a password too.
    # shellcheck disable=SC2086
    try_docker run -d --name "$(print_try_name db)" --network none $TRY_DATABASE_LIMITS --label "$(print_installation_label)" \
        -e "POSTGRES_USER=$COPY_ADMIN" -e POSTGRES_INITDB_ARGS=--auth-host=scram-sha-256 -e "POSTGRES_PASSWORD=$(cat "$work/change/admin-password")" \
        "${image:-postgres:18-alpine}" > /dev/null || return 1
    until is_copy_ready; do
        ! is_stopped && [ "$waited" -lt "$COPY_START_SECONDS" ] || return 1
        sleep "${JOURNAL_EXTENSION_BEAT:-1}"
        waited=$((waited + 1))
    done
    # The backup gives rights to the user for hooks, and an update of the tables renews that user in both databases.
    ask_copy "CREATE ROLE \"$user\" LOGIN PASSWORD '$(cat "$work/change/password")'" \
        "CREATE DATABASE \"$database\" OWNER \"$user\" TEMPLATE template0" \
        "CREATE DATABASE \"${database}_shell\" OWNER \"$user\" TEMPLATE template0" || return 1
    add_hooks_user "$COPY_ADMIN" "$database" "$(print_try_name db)" || return 1
    add_viewer_users "$COPY_ADMIN" "$(print_try_name db)" || return 1
    ! runs_in_cluster . || add_cluster_users || return 1
    run_stoppable load_dump_into_copy "$backup" "$database" || return 1
    copy_shell_database "$work" "$user" "${database}_shell" || return 1
    add_look_user "$work" "$database"
}

load_dump_into_copy() {
    print_dump "$1" |
        try_docker exec -i "$(print_try_name db)" psql -q -X -v ON_ERROR_STOP=1 -U "$COPY_ADMIN" -d "$2" > /dev/null
}

# Whether the disk of k3s has room for the copy: the backup unpacked, the database made of it and what a try adds.
has_copy_room() {
    local bytes free
    [ "$TRIES_IN_K3S" = yes ] || return 0
    free=$(read_step_room)
    bytes=$(print_dump "$1" | wc -c)
    [ -z "$free" ] || [ "$free" -ge $((bytes * 3 / 1073741824 + $(read_step_space_needed))) ]
}

# The database of the shell is in no backup and small, so it comes straight from the journal: the journal gives rights in
# both, so a copy without it cannot be read: copy_shell_database <work> <user> <database>
copy_shell_database() {
    local work=$1 user=$2 database=$3
    run_in_database pg_dump -U "$(read_database_admin)" -d "$database" < /dev/null > "$work/change/shell.sql" || return 1
    try_docker exec -i "$(print_try_name db)" psql -q -X -v ON_ERROR_STOP=1 -U "$COPY_ADMIN" -d "$database" \
        < "$work/change/shell.sql" > /dev/null
}

add_look_user() {
    local work=$1 database=$2
    random_hex 16 > "$work/change/look-password"
    ask_copy "CREATE ROLE $COPY_LOOK LOGIN PASSWORD '$(cat "$work/change/look-password")'" || return 1
    try_docker exec "$(print_try_name db)" psql -q -X -v ON_ERROR_STOP=1 -U "$COPY_ADMIN" -d "$database" \
        -c "GRANT SELECT ON public.migrations TO $COPY_LOOK" < /dev/null > /dev/null
}

# Keeps the users of the journal out of the copy and ends every session but its own, so nothing changes the copy while
# it is read. The user for hooks has a password that follows from the key of the copy.
shut_out_copy_users() {
    ask_copy "ALTER ROLE \"$(read_database_owner)\" NOLOGIN" \
        "ALTER ROLE \"$(read_database_name)_hooks\" NOLOGIN" \
        "SELECT pg_terminate_backend(pid, 10000) FROM pg_stat_activity WHERE pid <> pg_backend_pid() AND backend_type = 'client backend'"
}

let_copy_user_in() {
    ask_copy "ALTER ROLE \"$(read_database_owner)\" LOGIN"
}

# Runs a command of an image in the copy: no socket, no folder and no setting of this journal, and a key of its own.
#   run_in_copy <work> <image> <database user> <password file> <artisan arguments...>
run_in_copy() {
    local work=$1 image=$2 user=$3 password=$4
    shift 4
    [ -f "$work/change/key" ] || printf 'base64:%s\n' "$(random_base64 32)" > "$work/change/key"
    # The settings are options, each a word of its own.
    # shellcheck disable=SC2086
    try_docker run --rm -i --name "$(print_try_name app)" --network "container:$(print_try_name db)" $TRY_LIMITS $TRY_RIGHTS \
        --label "$(print_installation_label)" \
        ${JOURNAL_COPY_SETTINGS:-} \
        -e APP_ENV=production -e APP_DEBUG=false -e "APP_KEY=$(cat "$work/change/key")" \
        -e DB_CONNECTION=pgsql -e DB_HOST=127.0.0.1 -e DB_PORT=5432 \
        -e "DB_DATABASE=$(read_database_name)" -e "DB_USERNAME=$user" -e "DB_PASSWORD=$(cat "$password")" \
        -e CACHE_STORE=array -e SESSION_DRIVER=array -e BROADCAST_CONNECTION=log -e APP_MAINTENANCE_DRIVER=file \
        "$image" php artisan "$@"
}

# The new image with the extension, as the journal's ordinary user.
run_extension_in_copy() {
    local work=$1
    shift
    run_in_copy "$work" "$(print_app_image "$work")" "$(read_database_owner)" "$work/change/password" "$@"
}

# The image of before reads the copy as it was, as the superuser and with every extension off.
snapshot_copy() {
    local work=$1
    JOURNAL_COPY_SETTINGS='-e JOURNAL_EXTENSIONS_OFF=all' run_in_copy "$work" "$(print_previous_app_image "$work")" \
        "$COPY_ADMIN" "$work/change/admin-password" journal:snapshot-extension-copy
}

# The same image compares the copy afterwards, as the user that only reads. It boots without asking the database.
compare_copy() {
    local work=$1 package=$2
    JOURNAL_COPY_SETTINGS='-e JOURNAL_EXTENSIONS_OFF=all -e JOURNAL_WITHOUT_DATABASE=yes' run_in_copy "$work" \
        "$(print_previous_app_image "$work")" "$COPY_LOOK" "$work/change/look-password" \
        journal:compare-extension-copy "$package"
}

# The id of the app's image from before the build.
print_previous_app_image() {
    local image id wanted
    wanted=$(print_app_image "$1")
    while read -r image id; do
        [ "$image" != "$wanted" ] || printf '%s\n' "$id"
    done < "$1/image-ids"
}

print_app_image() {
    sed -n 's/^app //p' "$1/images"
}

# Sorts the list of changes into <work>/change/migrations, tables, sequences and gones; fails for a name
# that does not follow from the extension. Refused changes go into <work>/change/refused.
read_table_list() {
    local work=$1 tab type name
    tab=$(printf '\t')
    : > "$work/change/migrations"
    : > "$work/change/tables"
    : > "$work/change/sequences"
    : > "$work/change/gones"
    : > "$work/change/refused"
    while IFS="$tab" read -r type name; do
        case $type in
            migration | table | sequence | gone)
                is_name_of_extension "$work" "$type" "$name" || return 1
                printf '%s\n' "$name" >> "$work/change/${type}s" ;;
            refused) printf '%s\n' "$name" >> "$work/change/refused" ;;
        esac
    done < "$work/changes.log"
}

# A table or sequence, also one that is gone, is the key, with _ for -, alone or followed by _; a migration is one of
# the files handed over.
is_name_of_extension() {
    local work=$1 type=$2 name=$3 prefix
    is_plain_word "$name" || return 1
    if [ "$type" = migration ]; then
        has_migration_file "extensions/$(cat "$work/package")" "$name"
        return
    fi
    prefix=$(tr '-' '_' < "$work/key")
    case $name in "$prefix" | "$prefix"_*) return 0 ;; esac
    return 1
}

# Whether a migration is a file of the package, or of one of its domains: has_migration_file <package folder> <name>
has_migration_file() {
    local file
    for file in "$1/database/migrations/$2.php" "$1"/domain/*/database/migrations/"$2.php"; do
        [ ! -f "$file" ] || return 0
    done
    return 1
}

# A name that stands safely in a statement: letters, digits and _.
is_plain_word() {
    local LC_ALL=C
    case $1 in '' | *[!A-Za-z0-9_]*) return 1 ;; esac
}

# The names of a list as -t arguments of pg_dump, and as a list of a statement.
print_table_options() {
    local name
    while IFS= read -r name; do
        printf -- ' -t public.%s' "$name"
    done
}

# Dumps the tables and sequences of the two lists, with their rows and without owners or rights, into the file; fails
# when pg_dump does, or the dump is too large or misses its end: dump_tables <container> <user> <work> <file>
dump_tables() {
    local container=$1 user=$2 work=$3 file=$4 options status
    options=$(cat "$work/change/tables" "$work/change/sequences" | print_table_options)
    [ -n "$options" ] || { : > "$file" && return 0; }
    {
        status=0
        # The names are plain words, so they split into arguments.
        # shellcheck disable=SC2086
        try_docker exec "$container" pg_dump --no-owner --no-privileges -U "$user" -d "$(read_database_name)" $options ||
            status=$?
        echo "$status" > "$file.status"
    } | head -c "$MOST_DUMP_BYTES" > "$file"
    [ "$(cat "$file.status")" = 0 ] && [ "$(wc -c < "$file")" -lt "$MOST_DUMP_BYTES" ] &&
        tail -n 10 "$file" | grep -qx -- '-- PostgreSQL database dump complete'
}

# Steps 5 to 9: the backup is loaded into the copy, the tables are made there and dumped, and the pages are opened.
try_on_copy() {
    local work=$1 version=$2 backup=$3 package
    package=$(cat "$work/package")
    check_stop "$work"
    has_copy_room "$backup" || fail_change "$work" space update.extension_space
    has_try_memory || fail_change "$work" memory update.extension_memory
    start_copy "$work" "$backup" || fail_after_stop "$work" copy update.extension_copy
    make_extension_tables "$work" "$package"
    open_extension_pages "$work" "$version"
    remove_try_containers
}

# The extension migrates the copy; what it changed is read before and after by the image without it.
make_extension_tables() {
    local work=$1 package=$2 made=yes
    check_stop "$work"
    run_try "$work/look.log" "$MOST_SNAPSHOT_BYTES" snapshot_copy "$work" < /dev/null ||
        {
            head -c 4000 "$work/look.log" | clean_output
            fail_unrun_try "$work" "$work/look.log"
            fail_after_stop "$work" copy update.extension_copy
        }
    grep '^{' "$work/look.log" | tail -n 1 > "$work/before.json"
    run_try "$work/tables.log" "$MOST_TRY_BYTES" run_extension_in_copy "$work" journal:install-extension-tables \
        < /dev/null ||
        made=
    print_log "$work/tables.log"
    fail_unrun_try "$work" "$work/tables.log"
    [ -n "$made" ] || fail_after_stop "$work" load update.extension_load
    shut_out_copy_users || fail_change "$work" copy update.extension_copy
    run_try "$work/changes.log" "$MOST_TRY_BYTES" compare_copy "$work" "$package" \
        < "$work/before.json" || made=
    print_log "$work/changes.log"
    fail_unrun_try "$work" "$work/changes.log"
    read_table_list "$work" || fail_change "$work" tables update.extension_tables
    if [ -s "$work/change/refused" ]; then
        note_change detail "$(tr '\n' ';' < "$work/change/refused")"
        fail_change "$work" tables update.extension_tables
    fi
    [ -n "$made" ] || fail_after_stop "$work" copy update.extension_copy
    let_copy_user_in || fail_change "$work" copy update.extension_copy
    # Before a page is opened, so the tables hold what their migrations put in them and no more.
    dump_tables "$(print_try_name db)" "$(read_database_owner)" "$work" "$work/change/tables.sql" ||
        fail_change "$work" copy update.extension_copy
}

open_extension_pages() {
    local work=$1 version=$2 opened=yes tab type address why
    check_stop "$work"
    run_try "$work/pages.log" "$MOST_TRY_BYTES" run_extension_in_copy "$work" journal:open-pages "$version" \
        < /dev/null || opened=
    print_log "$work/pages.log"
    fail_unrun_try "$work" "$work/pages.log"
    if [ -z "$opened" ]; then
        tab=$(printf '\t')
        while IFS="$tab" read -r type address why; do
            [ "$type" != failed ] || { note_change detail "$address: $why" && break; }
        done < "$work/pages.log"
        fail_after_stop "$work" page update.extension_page
    fi
}
