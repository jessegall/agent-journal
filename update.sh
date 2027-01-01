#!/bin/sh
# Updates this installation to the tip of its branch; run it by hand: ./update.sh [--without-asking]
#   Builds its images, backs up the database, migrates it and restarts the services. It waits for running work, which
#   --without-asking does not ask the journal about.
set -eu

main() {
    local folder scripts installed tip work lock service_memory_failed=
    JOURNAL_TEXTS=${JOURNAL_TEXTS:-}
    BACKUP_FILE=${BACKUP_FILE:-}
    PATH=$PATH
    umask 077
    scripts=$(find_script_folder "$0")
    folder=${JOURNAL_UPDATE_FOLDER:-$scripts}
    cd "$folder"
    load_libraries "$scripts"
    read_options "$@"
    require_tools
    installed=$(read_installed_commit) || fail "$(print_text update.no_installed_commit)"
    work=$folder/.update/work
    lock=$folder/.update/lock
    if [ -n "${JOURNAL_EXTENSION_CHANGE:-}" ]; then
        # Beginning an update puts right what a cut-off one left, which is all the updater asks for with recover.
        begin_update "$work" "$lock" "$installed"
        [ "$JOURNAL_EXTENSION_CHANGE" = recover ] || run_extension_change "$folder" "$work" "$lock" "$installed"
        exit 0
    fi
    if [ -z "${JOURNAL_UPDATE_FOLDER:-}" ]; then
        begin_update "$work" "$lock" "$installed"
        download_candidate "$work" "$lock" "$installed"
        hand_over_to_candidate "$work" "$folder"
    fi
    drop_lock_at_exit "$lock"
    if ! has_host_only_session; then
        clear_work "$work"
        fail "$(print_text update.session_domain)"
    fi
    if ! has_play_domain_apart "$(read_setting JOURNAL_PLAY_DOMAIN)" "$(read_setting JOURNAL_DOMAIN)"; then
        clear_work "$work"
        fail "$(print_text install.play_domain)"
    fi
    if runs_in_cluster "$folder"; then
        with_cluster_settings run_cluster_update "$folder" "$work" "$lock" "$installed"
        exit 0
    fi
    tip=$(cat "$work/target")
    make_build_space "$work"
    mark_phase "$lock" "swap to $tip"
    swap_in_candidate "$work"
    set_earlier_folders_aside
    allow_live_origins
    run_as_production
    write_setup_code
    write_front_door_ipv6
    write_play_port
    keep_installation_id
    prepare_viewer || abort_update "$work" "$(print_text update.viewer_not_prepared)"
    switch_demos_on
    PATH=$(add_tools "$(provide_jq "$work")")
    fit_service_memory
    docker compose config > /dev/null || abort_update "$work" "$(print_text update.compose_rejected)"
    mark_phase "$lock" "build $tip"
    build_images "$work"
    check_built_programs "$work"
    mark_phase "$lock" "check $tip"
    verify_release "$work"
    keep_plugin_releases . || abort_update "$work" "$(print_text update.releases_not_kept)"
    prepare_viewer_login || abort_update "$work" "$(print_text update.viewer_no_login)"
    prepare_demo_sockets docker compose || abort_update "$work" "$(print_text update.services_not_started)"
    if can_roll_release "$work"; then
        print_text update.rolling
        [ ! -f "$work/migrates-beside" ] || migrate_beside_release "$work" "$lock" "$folder/backups" "$installed" "$tip"
        make_waiting_agent_images "$work"
        mark_phase "$lock" "start $tip"
        start_rolling_release "$work" "$tip"
    else
        print_text update.holding
        start_held_release "$work" "$lock" "$folder/backups" "$installed" "$tip"
    fi
    check_installed_service_memory "$folder" "$work" || service_memory_failed=yes
    clear_failed_database
    clear_old_versions "$(count_update_hours "$work")h"
    clear_old_dumps "$folder/backups"
    clear_work "$work"
    [ -z "$service_memory_failed" ] || fail "$(print_text update.service_memory_limit)"
    print_text update.updated tip "$tip"
    exit 0
}

# Holds writers during a release that changes the database or services that take work before the app starts.
start_held_release() {
    local work=$1 lock=$2 backups=$3 installed=$4 tip=$5
    # The old release serves while the new one builds and while running work ends; only then does new work wait, and
    # work that started in between gets a short while to end before the backup and the migration.
    mark_waiting_for_agents "$lock"
    ensure_idle "${JOURNAL_UPDATE_WORK_WAIT:-1800}" || abort_update "$work" "$(print_text update.work_started)"
    hold_new_work "$work"
    ensure_idle "${JOURNAL_UPDATE_HELD_WAIT:-120}" || abort_update "$work" "$(print_text update.work_started)"
    stop_writers || abort_update "$work" "$(print_text update.not_stopped)"
    mark_phase "$lock" "backup $tip"
    back_up_database "$backups" "$installed" "$work"
    mark_phase "$lock" "migrate $tip"
    migrate_database "$work" "$backups"
    make_waiting_agent_images "$work"
    mark_phase "$lock" "start $tip"
    start_services "$work" "$tip"
    rm -f "$lock/holds"
}

# Changes the tables while the old release serves, which goes on with them. The dump made first is never put back by the
# update, as people work after it was made.
migrate_beside_release() {
    local work=$1 lock=$2 backups=$3 installed=$4 tip=$5
    mark_phase "$lock" "backup $tip"
    write_backup "$backups" "$installed" || abort_update "$work" "$(print_text update.backup_failed)"
    mark_phase "$lock" "migrate $tip"
    migrate_beside_running_journal docker compose run --rm --no-deps -T app ||
        abort_update "$work" "$(print_text update.migration_failed folder "$backups")"
}

# Takes the lock, puts right what an update that was cut off left, and drops the lock however this update ends.
begin_update() {
    local stopped
    mkdir -p "$(dirname "$2")"
    stopped=$(cat "$2/phase" 2>/dev/null || true)
    acquire_lock "$2" || busy "$2"
    drop_lock_at_exit "$2"
    recover_interrupted_update "$1" "$3" "$stopped"
    clear_work "$1"
}

# Unpacks the branch's newest release beside the installed one and notes its commit; ends here when it runs already.
download_candidate() {
    local tip
    mark_phase "$2" download
    tip=$(fetch_tip "$1/branch.tar.gz") || fail "$(print_download_failure $?)"
    if [ "$tip" = "$3" ]; then
        print_text update.already_newest commit "$3"
        clear_work "$1"
        exit 0
    fi
    [ -n "$tip" ] || fail "$(print_text update.download_empty)"
    print_text update.updating installed "$3" tip "$tip"
    unpack_release "$1/branch.tar.gz" "$1/candidate"
    echo "$tip" > "$1/target"
}

# Why the download failed: GitHub refused it, which curl ends with 22 for, or it did not answer.
print_download_failure() {
    if [ "$1" -eq 22 ]; then
        print_text update.github_needed
    else
        print_text update.download_failed
    fi
}

# Goes on with the new release's own update script, so what it changed about updating holds for this update already; a
# release whose script takes no update over is installed by this one.
hand_over_to_candidate() {
    grep -q JOURNAL_UPDATE_FOLDER "$1/candidate/update.sh" 2>/dev/null || return 0
    export JOURNAL_UPDATE_FOLDER="$2"
    exec sh "$1/candidate/update.sh"
}

# Takes the options of a run by hand, which the new release's script finds in the environment.
read_options() {
    case "$*" in
        '') ;;
        --without-asking) export JOURNAL_UPDATE_WITHOUT_ASKING=yes ;;
        --help) print_text update.usage && exit 0 ;;
        *) print_text update.usage >&2 && exit 64 ;;
    esac
}

is_without_asking() {
    [ "${JOURNAL_UPDATE_WITHOUT_ASKING:-}" = yes ]
}

# Says why the update ends unless no work runs within the given seconds: 1 when work goes on, 2 when nobody knows.
ensure_idle() {
    local response status=0
    ! is_without_asking || return 0
    response=$(wait_for_idle_journal "$1") || status=$?
    case $status in
        0) return 0 ;;
        1) print_text update.work_runs answer "$response" >&2 ;;
        *) print_text "update.$(runs_in_cluster . && echo pods || echo work)_unknown" answer "$response" >&2 ;;
    esac
    print_text update.without_asking >&2
    return "$status"
}

# Waits while an agent works or storage work runs, saying what it waits for. Prints what still runs and returns 1
# when the wait ends, or prints the journal's error and returns 2 when it cannot say.
wait_for_idle_journal() {
    local seconds=$1 waited=0 running
    while :; do
        running=$(ask_running_work) || {
            [ -n "$running" ] && print_cause "$running" || print_text update.no_answer
            return 2
        }
        [ -n "$running" ] || return 0
        [ "$waited" -lt "$seconds" ] || { printf '%s' "$running" | tr '\n' ';'; return 1; }
        printf 'Waiting for the work that still runs:\n%s\n' "$running" >&2
        sleep 10
        waited=$((waited + 10))
    done
}

# The cause in an error of the app: its first line, without the time before it and the query and the trace behind it.
print_cause() {
    printf '%s\n' "$1" | grep -m 1 . | sed -e 's/^\[[^]]*\] [a-z]*\.ERROR: //' -e 's/ (Connection: .*//' -e 's/ {"exception".*//'
}

# Holds incoming requests on both the running app and the new image, including upgrades from file maintenance.
hold_new_work() {
    touch "$1/held"
    ! is_without_asking || print_text update.without_asking_now
    run_limited "$APP_ANSWER_SECONDS" run_in_app php artisan down >/dev/null || is_without_asking ||
        abort_update "$1" "$(print_text update.not_stopped)"
    shared_maintenance down || abort_update "$1" "$(print_text update.not_stopped)"
}

# Changes the Redis hold even when the image normally stores maintenance mode in a local file.
shared_maintenance() {
    docker compose run --rm --no-deps -T -e APP_MAINTENANCE_DRIVER=cache -e APP_MAINTENANCE_STORE=redis \
        app php artisan "$1" >/dev/null
}

# Stops every writer besides the held app, including workers left behind by a removed service. Restarting the held app
# drains requests already in progress before it entered maintenance mode.
stop_writers() {
    local running service container
    running=$(docker compose ps --status running --format '{{.Service}} {{.ID}}') || return 1
    while read -r service container; do
        case $service in
            ''|app|web|machine-connect|network-door|updater|agent-docker|postgres|redis|signals) ;;
            *) set -- "$@" "$container" ;;
        esac
    done <<EOF
$running
EOF
    [ "$#" -eq 0 ] || docker stop "$@" >/dev/null || return 1
    docker compose restart --no-deps app
}

# Lets the journal take work again.
release_new_work() {
    run_limited "$APP_ANSWER_SECONDS" run_in_app php artisan up >/dev/null
}

# The folder this script lies in: the installation's, or the new release's once it took the update over.
find_script_folder() {
    (cd "$(dirname "$1")" && pwd)
}

# The shell code the update shares with the installer, from the release this script belongs to.
load_libraries() {
    local library
    for library in settings random artifact-viewer ports demos installation github-key release lock docker-removal image-cleanup disk-room dumps build \
        image-inputs pull-images program-sources cluster-journal cluster-update rolling-release connected-services service-memory jq folder-access try-containers \
        extension-files extension-copy extension-tables extension-change extension-cluster journal-records; do
        # shellcheck disable=SC1090
        . "$1/scripts/lib/$library.sh"
    done
    for library in process-tree agents-docker cluster cluster-steps; do
        # shellcheck disable=SC1090
        . "$1/installer/lib/$library.sh"
    done
    # shellcheck disable=SC1091
    . "$1/resources/terminal/lib/texts.sh"
    # The folder of the journal still has the texts of the release before, until the new one takes its place.
    JOURNAL_TEXTS=$1/resources/terminal/texts.tsv
}

require_tools() {
    local tool
    for tool in curl tar gzip head grep sed find sort cksum cat mv rm mkdir date df; do
        command -v "$tool" >/dev/null 2>&1 || fail "$(print_text update.tool_needed tool "$tool")"
    done
    runs_in_cluster . || require_docker
}

require_docker() {
    command -v docker >/dev/null 2>&1 || fail "$(print_text update.docker_needed)"
    docker info --format '{{.ServerVersion}}' >/dev/null 2>&1 || fail "$(print_text update.docker_silent)"
}

# The branch's tip commit: the tarball is kept in the work folder and the commit is read from it.
fetch_tip() {
    local repository=${JOURNAL_REPOSITORY:-$(read_setting JOURNAL_REPOSITORY)} branch=${JOURNAL_BRANCH:-$(read_setting JOURNAL_BRANCH)}
    repository=${repository:-https://github.com/jessegall/agent-journal}
    branch=${branch:-version-6}
    mkdir -p "$(dirname "$1")"
    download_release "$repository" "$branch" "$1" || return
    commit_of_release "$1"
}

busy() {
    print_text update.busy process "$(cat "$1/pid")" >&2
    exit 3
}

mark_phase() {
    echo "$2" > "$1/phase"
}

# Has the journal start no new turn while the update waits for its agents: mark_waiting_for_agents <lock folder>
mark_waiting_for_agents() {
    : > "$1/holds"
}

clear_work() {
    rm -rf "$1"
}

# An earlier update that died leaves its phase and its work folder. Once it wrote the commit it went to, the new release
# holds and only its work goes; before that, its files and images go back to the release .installed-commit names.
recover_interrupted_update() {
    local target pending= restart=
    [ -z "$3" ] || print_text update.earlier_stopped phase "$3" commit "$2"
    if [ -d "$1/change" ]; then
        if runs_in_cluster .; then
            with_cluster_settings recover_cluster_change "$1"
            return $?
        fi
        PATH=$(add_tools "$(provide_jq "$1")")
        recover_extension_change "$1"
        return $?
    fi
    if runs_in_cluster .; then
        recover_cluster_candidate "$1" "$2"
        return $?
    fi
    target=$(cat "$1/target" 2>/dev/null || true)
    if [ -n "$target" ] && [ "$target" = "$2" ]; then
        mark_phase "$(dirname "$1")/lock" "start $2"
        PATH=$(add_tools "$(provide_jq "$1")")
        [ ! -f "$1/rolling-app" ] || finish_rolling_release "$1"
        [ ! -f "$1/held" ] || finish_release "$1"
        return 0
    fi
    if [ -f "$1/rolling-app" ]; then
        abandon_rolling_release "$1" || return 1
        restore_images "$1"
        [ ! -d "$1/previous" ] || restore_previous "$1"
        return 0
    fi
    if [ -d "$1/previous" ]; then
        restore_images "$1"
        restore_previous "$1"
        restart=yes
    fi
    [ ! -f "$1/dump" ] || pending=yes
    restore_database "$1" || return 1
    if [ -f "$1/held" ]; then
        resume_old_release "$1" || return 1
    elif [ -n "$pending$restart" ]; then
        # Without a phase an earlier run put the files back and only the database was left.
        case ${3:-start of an earlier run} in
            'start '*) restart_old_release "$1" ;;
            *) start_behind_front_door >/dev/null 2>&1 ;;
        esac || print_text update.services_not_restarted >&2
        [ -z "$3$pending" ] || release_new_work || :
    fi
}

# Puts the work folder's previous release back in place of the candidate that was swapped in.
restore_previous() {
    local entry
    mkdir -p "$1/failed"
    for entry in $(list_release_entries .); do
        mv -- "$entry" "$1/failed/"
    done
    for entry in $(list_release_entries "$1/previous"); do
        mv -- "$1/previous/$entry" .
    done
    rm -rf "$1/previous"
    write_viewer_build
}

# Prints the names in a folder that belong to a release and not to the installation's owner.
list_release_entries() {
    local path
    for path in "$1"/* "$1"/.[!.]*; do
        [ -e "$path" ] || [ -L "$path" ] || continue
        is_kept "$(basename "$path")" || basename "$path"
    done
}

is_kept() {
    list_kept_entries | grep -qx -- "$1"
}

# Moves the old release's files into previous and the candidate's into place; the kept entries stay where they are.
swap_in_candidate() {
    local entry
    mkdir "$1/previous"
    for entry in $(list_release_entries .); do
        mv -- "$entry" "$1/previous/"
    done
    for entry in $(list_release_entries "$1/candidate"); do
        mv -- "$1/candidate/$entry" .
    done
    add_missing_entries "$1/candidate"
}

# The release's folders the installation keeps, such as storage, may hold new empty skeleton folders: add what is
# not there yet, never replacing a file.
add_missing_entries() {
    local entry
    for entry in $(list_kept_entries); do
        [ -e "$1/$entry" ] || continue
        [ -e "$entry" ] || { mv -- "$1/$entry" "$entry"; continue; }
        # An existing file is never replaced, which cp -n reports as a failure on some systems.
        cp -Rnp "$1/$entry/." "$entry/" 2>/dev/null || true
    done
}

# Prints the name and the image of every service Compose builds, one a line, as compose config names them.
list_built_images() {
    local line name= image= is_built=no
    while IFS= read -r line; do
        case $line in
            '  '[a-zA-Z0-9_-]*:)
                print_built_image "$is_built" "$name" "$image"
                name=${line#  }
                name=${name%:}
                image=$name
                is_built=no
                ;;
            [a-z]*)
                print_built_image "$is_built" "$name" "$image"
                is_built=no
                ;;
            '    image: '*) image=${line#    image: } ;;
            '    build:'*) is_built=yes ;;
        esac
    done
    print_built_image "$is_built" "$name" "$image"
}

print_built_image() {
    [ "$1" = no ] || printf '%s %s\n' "$2" "$3"
}

# Clears what earlier versions left when the disk is too full for a build, and ends the update when that is not enough;
# nothing of the installed release has changed yet.
make_build_space() {
    date +%s > "$1/started"
    ! has_build_space || return 0
    print_text update.clearing_space
    clear_old_versions 1h
    has_build_space && return 0
    clear_work "$1"
    fail "$(print_text update.no_space free "$(read_free_gigabytes)" needed "$BUILD_SPACE_NEEDED")"
}

# The whole hours since the update started, rounded up: a build file this build used is never older.
count_update_hours() {
    echo $((($(date +%s) - $(cat "$1/started")) / 3600 + 1))
}

# Builds every image Compose builds, keeping the one it replaces as :previous; Docker builds again only the steps whose
# files changed, and starting the services replaces only the containers whose image is new.
build_images() {
    local service image key
    docker compose config | list_built_images > "$1/images"
    while read -r service image; do
        docker tag "$image" "$image:previous" 2>/dev/null || true
    done < "$1/images"
    # The names of the services are words of their own.
    # shellcheck disable=SC2046
    ! pull_release_images $(sed 's/ /=/' "$1/images") || return 0
    print_text update.building
    key=$(read_github_key) || key=
    JOURNAL_GITHUB_KEY=$key build_compose_images "$1/images" || abort_update "$1" "$(print_text update.image_not_built)"
}

# Ends the update while the old release still runs when a new image holds a program that was built from other files.
check_built_programs() {
    local service image status
    while read -r service image; do
        status=0
        check_program_sources . "$service" "$image" run_in_docker_image || status=$?
        case $status in
            0) ;;
            1) abort_update "$1" "$(print_text update.program_other_sources program "$OTHER_PROGRAM")" ;;
            *) abort_update "$1" "$(print_text update.programs_not_checked)" ;;
        esac
    done < "$1/images"
}

# A packed database dump of what the old release left, kept in the backups folder.
back_up_database() {
    write_backup "$1" "$2" || abort_update "$3" "$(print_text update.backup_failed)"
    echo "$BACKUP_FILE" > "$3/dump"
}

# Writes the dump and names it in BACKUP_FILE; fails when the database gives none: write_backup <backups> <commit>
write_backup() {
    local stamp file
    if runs_in_cluster .; then
        back_up_cluster_database "$(print_journal_namespace .)" "$1" "$2"
        return
    fi
    stamp=$(date +%Y%m%d-%H%M%S)
    file=$1/$stamp-$2.sql
    mkdir -p "$1"
    print_text update.backing_up file "$file"
    # The options are words of their own.
    # shellcheck disable=SC2086
    docker compose exec -T postgres pg_dump -U "$(read_database_user)" -d "$(read_database_name)" \
        $DUMP_WITHOUT_LINKS > "$file" ||
        { rm -f "$file"; return 1; }
    pack_dump "$file"
    [ ! -f "$file.gz" ] || file=$file.gz
    BACKUP_FILE=$file
}

# Puts the database back from the dump this update made, so the old release finds it as it left it. The dump is only named
# while no new work runs: once the journal takes work again, going back would lose what was written since.
restore_database() {
    local dump
    dump=$(cat "$1/dump" 2>/dev/null) || return 0
    if restore_dump "$dump" "$(read_database_user)" "$(read_database_name)"; then
        print_text update.database_back >&2
        start_connections_anew
    else
        print_text update.database_not_back file "$dump" >&2
        return 1
    fi
    rm -f "$1/dump"
}

# The connection service holds what PHP told it last and takes nothing older, so it starts anew beside a database that
# was put back. A release without that service has none to start.
start_connections_anew() {
    docker compose restart connections >/dev/null 2>&1 || :
}

# Removes what an earlier update that failed made of the database, once an update holds.
clear_failed_database() {
    ask_postgres "$(read_database_user)" "DROP DATABASE IF EXISTS \"$(read_database_name)_failed\"" || :
}

read_database_user() {
    local user
    user=$(read_setting DB_USERNAME)
    echo "${user:-journal}"
}

read_database_name() {
    local name
    name=$(read_setting DB_DATABASE)
    echo "${name:-journal}"
}

# Runs the new release's migrations in a one-off container of the new image, never from scratch.
migrate_database() {
    migrate_in_new_container ||
        abort_update "$1" "$(print_text update.migration_failed folder "$2")"
}

# Ends the update while the old release still serves when the new release's own checks find a fault it ships, such as a
# service file the journal would leave out.
verify_release() {
    local problems status=
    print_text update.making_agent_images
    # The release makes its agent images here too, while the old one serves, so none is made while a chat waits.
    problems=$(docker compose run --rm app php artisan journal:check-release --agent-images 2>&1) || status=$?
    problems=$(printf '%s' "$problems" | tr '\n' ' ')
    case ${status:-0} in
        0) ;;
        # The images need tables the migrations have not made yet, so they are made after those.
        3) touch "$1/agent-images-wait" ;;
        4) abort_update "$1" "$(print_text update.agent_images_failed problems "$problems")" ;;
        *) abort_update "$1" "$(print_text update.release_refused problems "$problems")" ;;
    esac
}

# Makes the agent images that had to wait for the migrations: make_waiting_agent_images <work folder>
make_waiting_agent_images() {
    local problems
    [ -f "$1/agent-images-wait" ] || return 0
    problems=$(docker compose run --rm --no-deps -T app php artisan agent-images:ready 2>&1) ||
        abort_update "$1" "$(print_text update.agent_images_failed problems "$(printf '%s' "$problems" | tr '\n' ' ')")"
}

start_services() {
    local seconds=${JOURNAL_UPDATE_WAIT:-600}
    print_text update.restarting
    prepare_shared_folders || abort_update "$1" "$(print_text update.shared_folders_failed)"
    roll_app "$seconds" || abort_update "$1" "$(print_text update.app_unhealthy)"
    # Once the installed commit changes, recovery can only finish this release. Workers may write as soon as they start.
    write_installed_commit "$2" || abort_update "$1" "$(print_text update.services_not_started)"
    finish_release "$1"
}

# Starts any services the committed release still needs and lets requests through. A later update can retry this step.
finish_release() {
    local port seconds=${JOURNAL_UPDATE_WAIT:-600}
    port=$(read_setting APP_PORT)
    # Containers of a service the release no longer has stop and go, so a dropped service never keeps running.
    start_release_services "$1" || fail "$(print_text update.services_not_started)"
    connect_running_services || print_text update.services_not_started >&2
    release_new_work || shared_maintenance up || fail "$(print_text update.services_not_started)"
    wait_for_up "http://127.0.0.1:${port:-54700}" "$seconds" ||
        fail "$(print_text update.journal_silent port "${port:-54700}")"
    build_agent_images
    rm -f "$1/dump" "$1/held"
}

# Starts the services of the new release, whose front door goes on where it can and takes its settings once they run.
start_release_services() {
    if has_running_front_door && is_door_unchanged "$1"; then
        start_behind_front_door && recreate_changed_services "$1/previous" && load_front_door "$1" app
    else
        docker compose up -d --remove-orphans && recreate_changed_services "$1/previous"
    fi
}

# Makes anew each service whose mounted files differ from those of the release in the given folder. A container keeps
# the folder it started with, which the swap moved away, and Compose leaves it when only such a file changed.
recreate_changed_services() {
    recreate_if_changed "$1" agent-docker .docker/agent/dockerd.sh .docker/agent/subuid .docker/agent/subgid \
        installer/helm/journal/files/lib/agents-network.sh || return 1
    recreate_if_changed "$1" signals .docker/signals/start.sh
}

# Makes the service anew when one of these files is not what the release in the other folder holds.
recreate_if_changed() {
    local other=$1 service=$2
    shift 2
    [ "$(mark_files "$other" "$@")" != "$(mark_files . "$@")" ] || return 0
    docker compose up -d --no-deps --force-recreate --wait --wait-timeout "${JOURNAL_UPDATE_WAIT:-600}" "$service"
}

# A mark for what the files in a folder hold; a file that is missing counts as empty.
mark_files() (
    cd "$1" || exit 1
    shift
    cat "$@" 2>/dev/null | cksum
)

# Starts the new app beside the running one and stops the old one once the new one is healthy, so the front door always
# has an app to pass a request to; a journal whose app does not run yet starts it with the other services.
roll_app() {
    local seconds=$1 old container
    old=$(docker compose ps -q app) || return 1
    [ -n "$old" ] || return 0
    if ! start_new_app "$seconds" "$old" && ! retry_new_app "$seconds" "$old"; then
        remove_new_apps "$old"
        return 1
    fi
    for container in $old; do
        hand_over_requests "$container"
        docker stop "$container" >/dev/null && docker rm --volumes "$container" >/dev/null || return 1
    done
}

# Sends the requests the old app holds for the update back through the front door, which passes them to the new app.
hand_over_requests() {
    run_limited "$APP_ANSWER_SECONDS" docker exec "$1" php artisan journal:hand-over >/dev/null || :
}

# Gives the old release back (its files, the images it was built from and the database as it left it) and ends the update,
# naming what failed.
abort_update() {
    [ ! -d "$1/change" ] || abort_change "$1" "$2"
    print_text update.failed reason "$2" >&2
    [ ! -f "$1/rolling-app" ] || abandon_rolling_release "$1" || exit 1
    restore_images "$1"
    [ ! -d "$1/previous" ] || restore_previous "$1"
    restore_database "$1" || exit 1
    clear_old_dumps backups
    print_text update.old_release_back commit "$(read_installed_commit)" >&2
    if [ -f "$1/held" ]; then
        resume_old_release "$1" || exit 1
    fi
    exit 1
}

# Brings back the old services and clears both holds after the database has been restored.
resume_old_release() {
    if ! restart_old_release "$1" || ! shared_maintenance up || { ! release_new_work && ! is_without_asking; }; then
        print_text update.services_not_restarted >&2
        return 1
    fi
    rm -f "$1/held"
}

# Starts the services of the release that was put back, making anew those that run on files of the one given up.
restart_old_release() {
    start_behind_front_door >/dev/null 2>&1 && recreate_changed_services "$1/failed" >/dev/null 2>&1
}

# Tags each image the update built back to the one it replaced.
restore_images() {
    local service image
    [ -f "$1/images" ] || return 0
    while read -r service image; do
        docker tag "$image:previous" "$image" 2>/dev/null || true
    done < "$1/images"
}

fail() {
    echo "$1" >&2
    exit 1
}

main "$@"
