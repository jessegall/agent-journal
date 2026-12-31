#!/bin/sh
# Starts or stops a second journal for trials, from the commit of a checkout; the journal beside it is never touched.
#   start-journal.sh <checkout> <folder for its files> [database to copy: a container or a dump], or stop <folder>
# With ONLY_DATABASE=yes it starts the database, Redis and the program that judges commands alone.
set -eu

HERE=$(cd "$(dirname "$0")" && pwd)
COMPOSE=$HERE/compose.yaml

main() {
    if [ "$1" = stop ]; then
        stop_journal "$2"
        return
    fi
    stop_journal "$2"
    copy_checkout "$1" "$2"
    write_settings "$2"
    # Kept with the settings, so each later command on this journal leaves it closed.
    [ -z "${3:-}" ] || echo "HOOKS_CLOSED=true" >> "$2/.env"
    # With STARTS=yes it starts agents in containers itself, in a Docker of its own.
    [ "${STARTS:-no}" != yes ] || echo "HOOKS_STARTS=true" >> "$2/.env"
    keep_installed_memory_limits "$2"
    run_compose "$2" up --detach --wait postgres redis
    [ -z "${3:-}" ] || load_database "$2" "$3"
    run_compose "$2" run --rm --no-deps app php artisan migrate --force --quiet
    if [ "${ONLY_DATABASE:-no}" = yes ]; then
        start_hook_program "$2"
        return 0
    fi
    run_compose "$2" up --detach --wait app
    # shellcheck disable=SC2046 # one name to a service
    run_compose "$2" up --detach hooks reverb queue background web scheduler turns signals signal-listener images long signins \
        file-edits $(! starts_agents "$2" || echo agent-docker copies)
    run_compose "$2" ps
}

# Each command is judged by the hooks program: without it PHP waits for it in vain at every one.
start_hook_program() {
    if docker image inspect "${HOOKS_PROGRAM_IMAGE:-agent-journal-6-hooks}" > /dev/null 2>&1; then
        run_compose "$1" up --detach --wait hooks
    else
        echo "== the hooks program has no image here, so the commands of the recording are refused"
    fi
}

# Uses the installation's effective memory limits for the services the trial actually starts.
keep_installed_memory_limits() (
    local folder=$1 services name config
    cd "$folder" || return 1
    name=${JOURNAL_NAME:-journal-hooks}
    services=$(run_compose "$folder" config --services) || return 1
    . ./scripts/lib/settings.sh
    . ./scripts/lib/installation.sh
    fit_service_memory
    config=$(COMPOSE_PROJECT_NAME=$name docker compose --env-file "$folder/.env" \
        -f "$folder/compose.yaml" config --format json) || return 1
    printf '%s\n' "$config" | jq --arg services "$services" '
            ($services | split("\n")) as $trial
            | {services: (.services | with_entries(select(.key as $name | $trial | index($name)))
                | map_values(with_entries(select(.key | IN("mem_limit", "memswap_limit", "mem_reservation", "oom_score_adj"))))
                | with_entries(select(.value != {})))}
        ' > "$folder/storage/service-limits.json.new" || return 1
    mv -f "$folder/storage/service-limits.json.new" "$folder/storage/service-limits.json"
)

stop_journal() {
    [ -d "$1" ] || return 0
    [ ! -f "$1/.env" ] || run_compose "$1" down --volumes --remove-orphans --timeout 5 2> /dev/null || :
    case "$1" in */journal-hooks | */journal-events | */journal-trial/agent-journal-6) rm -rf "$1" ;; esac
}

# The files of the commit, with the libraries of the checkout and the page files built there: copy_checkout <checkout> <folder>
copy_checkout() {
    git clone --quiet --shared "$1" "$2"
    cp -Rc "$1/vendor" "$2/vendor" 2> /dev/null || cp -R "$1/vendor" "$2/vendor"
    [ ! -d "$1/public/build" ] || cp -Rc "$1/public/build" "$2/public/build" 2> /dev/null ||
        cp -R "$1/public/build" "$2/public/build"
    # The web server counts its busy threads only when it is told to.
    sed -i.bak "s|^\([[:space:]]*\)admin .*|&\\
\1metrics|" "$2/.docker/app/Caddyfile"
    count_work "$2"
    mkdir -p "$2/bootstrap/cache" "$2/storage/framework/cache" "$2/storage/framework/sessions" \
        "$2/storage/framework/views" "$2/storage/logs"
}

# Has the copy add up what it does, in the same way for every version.
count_work() {
    mkdir -p "$1/tests/Hooks/Counting"
    cp "$HERE"/Counting/*.php "$1/tests/Hooks/Counting/"
    sed -i.bak "s/ASKED_TABLES = 'none'/ASKED_TABLES = '${ASKED_TABLES:-none}'/" "$1/tests/Hooks/Counting/CountWorkProvider.php"
    sed -i.bak 's|^return \[|foreach (glob(__DIR__."/../tests/Hooks/Counting/*.php") as $file) {\
    require_once $file;\
}\
\
&\
    \\Tests\\Hooks\\Counting\\CountWorkProvider::class,|' "$1/bootstrap/providers.php"
}

# The database from a dump, or from the container that holds it: load_database <folder> <dump or container>
load_database() {
    if [ -f "$2" ]; then
        restore_dump "$1" "$2" journal
        [ ! -f "$2.shell" ] || restore_shell_dump "$1" "$2.shell"
    else
        copy_database "$1" "$2"
    fi
}

# The database of the shell stands in a dump of its own beside it: restore_shell_dump <folder> <file>
restore_shell_dump() {
    run_compose "$1" exec -T postgres createdb --username journal journal_shell
    restore_dump "$1" "$2" journal_shell
}

# A dump in the custom form of pg_dump, or SQL, plain or packed: restore_dump <folder> <file> <database>
restore_dump() {
    echo "== restoring the dump of $3"
    add_viewer_users "$1"
    change_disk_waits "$1" 'alter system set fsync = off'
    case "$(head -c 5 "$2" | LC_ALL=C tr -d '\000')" in
        PGDMP) run_compose "$1" exec -T postgres pg_restore --username journal --dbname "$3" \
            --no-owner --no-privileges --exit-on-error < "$2" ;;
        *) read_sql "$2" | run_compose "$1" exec -T postgres \
            psql --quiet --username journal --dbname "$3" --set ON_ERROR_STOP=1 > /dev/null ;;
    esac
    change_disk_waits "$1" 'alter system reset fsync'
}

# Makes the two users of the viewer of shared artifacts, which a dump of one database leaves out and a later migration
# gives rights: add_viewer_users <folder>
add_viewer_users() {
    local role
    for role in artifact_viewer_owner artifact_viewer; do
        run_compose "$1" exec -T postgres psql --quiet --username journal --dbname postgres \
            --command "DO \$\$ BEGIN CREATE ROLE $role; EXCEPTION WHEN duplicate_object THEN NULL; END \$\$" < /dev/null
    done
}

read_sql() {
    case "$1" in
        *.gz) gunzip -c "$1" ;;
        *) cat "$1" ;;
    esac
}

# Copies a real database, straight from one container to the other: copy_database <folder> <container>
# What waited to be done there is left out and what ran there ends, so the copy does nothing by itself. Its keys cannot be
# read, as this journal has a key of its own.
copy_database() {
    echo "== copying the database of $2"
    run_compose "$1" exec -T postgres createdb --username journal journal_shell
    copy_tables "$1" "$2" journal_shell
    copy_tables "$1" "$2" journal \
        --exclude-table-data=hook_events --exclude-table-data=bus_outbox --exclude-table-data=account_logins
    run_compose "$1" exec -T postgres psql --quiet --username journal --dbname journal --set ON_ERROR_STOP=1 << 'SQL'
update driver_runs set is_ended = true, is_in_turn = false where not is_ended;
update processes set status = 'stopped' where status in ('queued', 'starting', 'running', 'stopping');
update automations set status = 'off';
SQL
}

# The counts of the real database come along, so the copy plans its queries the same way and counts nothing anew:
# copy_tables <folder> <container> <database> [options of pg_dump]
copy_tables() {
    local folder=$1 container=$2 database=$3
    shift 3
    change_disk_waits "$folder" 'alter system set fsync = off'
    docker exec "$container" pg_dump --username journal --dbname "$database" --statistics --no-owner --no-privileges "$@" |
        run_compose "$folder" exec -T postgres \
            psql --quiet --username journal --dbname "$database" --set ON_ERROR_STOP=1 > /dev/null
    change_disk_waits "$folder" 'alter system reset fsync'
}

# The copy waits for the disk at no write, as a trial that breaks is made anew: change_disk_waits <folder> <statement>
change_disk_waits() {
    run_compose "$1" exec -T postgres psql --quiet --username journal --dbname postgres --set ON_ERROR_STOP=1 \
        --command "$2" --command checkpoint --command 'select pg_reload_conf()' > /dev/null
}

write_settings() {
    sed -e "s|^APP_KEY=.*|APP_KEY=base64:$(head -c 32 /dev/urandom | base64)|" -e "s|^APP_ENV=.*|APP_ENV=${JOURNAL_ENVIRONMENT:-production}|" \
        -e "s|^APP_DEBUG=.*|APP_DEBUG=$([ "${JOURNAL_ENVIRONMENT:-production}" = local ] && echo true || echo false)|" -e 's|^DB_HOST=.*|DB_HOST=postgres|' -e 's|^DB_DATABASE=.*|DB_DATABASE=journal|' \
        -e 's|^DB_USERNAME=.*|DB_USERNAME=journal|' -e 's|^DB_PASSWORD=.*|DB_PASSWORD=|' -e 's|^REDIS_HOST=.*|REDIS_HOST=redis|' \
        -e 's|^REVERB_HOST=.*|REVERB_HOST=reverb|' -e 's|^\(REVERB_APP_[A-Z]*\)=.*|\1=hooks|' "$1/.env.example" > "$1/.env"
}

# Uses the same trial services and resource limits for startup and cleanup.
run_compose() {
    local folder=$1
    shift
    set -- --env-file "$folder/.env" "$@"
    if [ -f "$folder/storage/service-limits.json" ]; then
        set -- --file "$folder/storage/service-limits.json" "$@"
    fi
    if starts_agents "$folder"; then
        set -- --file "$HERE/compose.agents.yaml" "$@"
    fi
    HOOKS_SOURCE=$folder docker compose --file "$COMPOSE" "$@"
}

starts_agents() {
    grep -qs '^HOOKS_STARTS=true' "$1/.env"
}

main "$@"
