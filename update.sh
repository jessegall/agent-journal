#!/bin/sh
# Updates this installation to the tip of its branch; run it by hand: ./update.sh
#   Builds only the images whose inputs changed, backs up the database, migrates it and restarts the services.
set -eu

main() {
    local folder scripts installed tip work lock config rebuilt
    umask 077
    scripts=$(find_script_folder "$0")
    folder=${JOURNAL_UPDATE_FOLDER:-$scripts}
    cd "$folder"
    load_libraries "$scripts"
    require_tools
    installed=$(read_installed_commit) || fail "$(print_text update.no_installed_commit)"
    work=$folder/.update/work
    lock=$folder/.update/lock
    if [ -z "${JOURNAL_UPDATE_FOLDER:-}" ]; then
        begin_update "$work" "$lock" "$installed"
        download_candidate "$work" "$lock" "$installed"
        hand_over_to_candidate "$work" "$folder"
    fi
    drop_lock_at_exit "$lock"
    tip=$(cat "$work/target")
    mark_phase "$lock" "swap to $tip"
    swap_in_candidate "$work"
    allow_live_origins
    config=$(docker compose config) || abort_update "$work" "$(print_text update.compose_rejected)"
    rebuilt=$(list_changed_images "$config" "$work/previous")
    mark_phase "$lock" "build $tip"
    build_images "$work" "$rebuilt"
    mark_phase "$lock" "check $tip"
    verify_release "$work"
    # The old release serves while the new one builds and while running work ends; only then does new work wait, and
    # work that started in between gets a short while to end before the backup and the migration.
    ensure_idle "${JOURNAL_UPDATE_WORK_WAIT:-1800}" || abort_update "$work" "$(print_text update.work_started)"
    hold_new_work
    ensure_idle "${JOURNAL_UPDATE_HELD_WAIT:-120}" || abort_update "$work" "$(print_text update.work_started)"
    mark_phase "$lock" "backup $tip"
    back_up_database "$folder/backups" "$installed" "$work"
    mark_phase "$lock" "migrate $tip"
    migrate_database "$work" "$folder/backups"
    mark_phase "$lock" "start $tip"
    start_services "$work"
    build_agent_images
    # The one step that decides: from here the new release holds, its files, its images and its mark.
    write_installed_commit "$tip"
    clear_work "$work"
    print_text update.updated tip "$tip"
    exit 0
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

drop_lock_at_exit() {
    # shellcheck disable=SC2064
    trap "drop_lock '$1'" EXIT
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
}

# Unpacks the branch's newest release beside the installed one and notes its commit; ends here when it runs already.
download_candidate() {
    local tip
    mark_phase "$2" download
    tip=$(fetch_tip "$1/branch.tar.gz") || fail "$(print_text update.download_failed)"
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

# Goes on with the new release's own update script, so what it changed about updating holds for this update already; a
# release whose script takes no update over is installed by this one.
hand_over_to_candidate() {
    grep -q JOURNAL_UPDATE_FOLDER "$1/candidate/update.sh" 2>/dev/null || return 0
    export JOURNAL_UPDATE_FOLDER="$2"
    exec sh "$1/candidate/update.sh"
}

# Ends the update with a reason unless no work runs within the given seconds; nothing has changed when it does.
ensure_idle() {
    local response status=0
    response=$(wait_for_idle_journal "$1") || status=$?
    case $status in
        0) return 0 ;;
        1) print_text update.work_runs answer "$response" >&2 ;;
        *) print_text update.work_unknown answer "$response" >&2 ;;
    esac
    return 1
}

# Waits while an agent works or storage work runs, saying what it waits for. Prints what still runs and returns 1
# when the wait ends, or prints the journal's error and returns 2 when it cannot say.
wait_for_idle_journal() {
    local seconds=$1 waited=0 running
    while :; do
        running=$(docker compose exec -T app php artisan journal:running-work 2>&1) || { printf '%s' "$running" | tr '\n' ' '; return 2; }
        [ -n "$running" ] || return 0
        [ "$waited" -lt "$seconds" ] || { printf '%s' "$running" | tr '\n' ';'; return 1; }
        printf 'Waiting for the work that still runs:\n%s\n' "$running" >&2
        sleep 10
        waited=$((waited + 10))
    done
}

# Starts no new work while the database is backed up and migrated: the journal takes no request and runs no queued job.
hold_new_work() {
    docker compose exec -T app php artisan down >/dev/null || fail "$(print_text update.not_stopped)"
}

# Lets the journal take work again; a journal that does not run has nothing to let go.
release_new_work() {
    docker compose exec -T app php artisan up >/dev/null 2>&1 || true
}

# The folder this script lies in: the installation's, or the new release's once it took the update over.
find_script_folder() {
    (cd "$(dirname "$1")" && pwd)
}

# The shell code the update shares with the installer, from the release this script belongs to.
load_libraries() {
    local library
    for library in settings installation release lock fingerprint; do
        # shellcheck disable=SC1090
        . "$1/scripts/lib/$library.sh"
    done
    # shellcheck disable=SC1091
    . "$1/resources/terminal/lib/texts.sh"
}

require_tools() {
    local tool
    for tool in curl tar gzip head grep sed find sort cksum cat mv rm mkdir date; do
        command -v "$tool" >/dev/null 2>&1 || fail "$(print_text update.tool_needed tool "$tool")"
    done
    command -v docker >/dev/null 2>&1 || fail "$(print_text update.docker_needed)"
    docker info --format '{{.ServerVersion}}' >/dev/null 2>&1 || fail "$(print_text update.docker_silent)"
}

# The branch's tip commit: the tarball is kept in the work folder and the commit is read from it.
fetch_tip() {
    local repository=${JOURNAL_REPOSITORY:-https://github.com/jessegall/agent-journal} branch=${JOURNAL_BRANCH:-version-6}
    mkdir -p "$(dirname "$1")"
    download_release "$repository" "$branch" "$1" || return 1
    commit_of_release "$1"
}

busy() {
    print_text update.busy process "$(cat "$1/pid")" >&2
    exit 3
}

mark_phase() {
    echo "$2" > "$1/phase"
}

clear_work() {
    rm -rf "$1"
}

# An earlier update that died leaves its phase and its work folder. Once it wrote the commit it went to, the new release
# holds and only its work goes; before that, its files and images go back to the release .installed-commit names.
recover_interrupted_update() {
    local target
    [ -z "$3" ] || print_text update.earlier_stopped phase "$3" commit "$2"
    target=$(cat "$1/target" 2>/dev/null || true)
    if [ -n "$target" ] && [ "$target" = "$2" ]; then
        clear_work "$1"
    elif [ -d "$1/previous" ]; then
        restore_images "$1"
        restore_previous "$1"
        docker compose up -d >/dev/null 2>&1 || print_text update.services_not_restarted >&2
    fi
    [ -z "$3" ] || release_new_work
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

# Prints the image of each service whose build inputs changed, as "service image" lines, comparing the new release
# with the previous one.
list_changed_images() {
    local previous=$2 service image context ignored
    ignored=$(list_kept_entries)
    echo "$1" | build_services | while read -r service image context; do
        [ "$(hash_context "$context" .dockerignore $ignored)" != "$(hash_context "$previous/$context" .dockerignore $ignored)" ] || continue
        echo "$service $image"
    done
}

# Reads the service, image and build context of every service Compose builds, as compose config prints them.
build_services() {
    local line entry name= image= context= inside=no building=no
    while IFS= read -r line; do
        case $line in
            services:*)
                inside=yes
                continue
                ;;
            [a-z]*)
                print_built_service "$name" "$image" "$context"
                context=
                inside=no
                ;;
        esac
        [ "$inside" = yes ] || continue
        entry=${line#  }
        entry=${entry%:}
        case $line in
            '  '[a-zA-Z0-9_-]*:)
                if is_service_name "$entry"; then
                    print_built_service "$name" "$image" "$context"
                    context=
                    name=$entry
                    image=$entry
                    building=no
                fi
                ;;
            '    image:'*)
                image=$(second_word "$line")
                building=no
                ;;
            '    build:'*)
                building=yes
                ;;
            '    '[a-z]*)
                building=no
                ;;
            '      context:'*)
                [ "$building" = no ] || context=$(second_word "$line")
                ;;
        esac
    done
    print_built_service "$name" "$image" "$context"
}

is_service_name() {
    case $1 in
        '' | *[!a-zA-Z0-9_-]*) return 1 ;;
    esac
}

# The second word of the line, as words split by blanks.
second_word() {
    local first second rest
    read -r first second rest << LINE
$1
LINE
    printf '%s\n' "$second"
}

# Prints the service, its image and its build context from the installation folder, for a service Compose builds.
print_built_service() {
    local context
    [ -n "$1" ] && [ -n "$3" ] || return 0
    case $3 in
        "$PWD"*)
            context=${3#"$PWD"}
            context=${context#/}
            ;;
        *) context=$3 ;;
    esac
    printf '%s %s %s\n' "$1" "$2" "${context:-.}"
}

# Builds each changed image, one by one so a failure names its service, keeping the image it replaces as :previous.
build_images() {
    local service image services=
    while read -r service image; do
        [ -n "$service" ] || continue
        echo "$service $image" >> "$1/rebuilt"
        docker tag "$image" "$image:previous" 2>/dev/null || true
        print_text update.building service "$service"
        services="$services $service"
    done <<EOF_IMAGES
$2
EOF_IMAGES
    [ -n "$2" ] || { print_text update.no_image_changed; return 0; }
    # One build of every changed image reads the folder once and builds their shared stages once, side by side.
    # shellcheck disable=SC2086
    docker compose build $services || abort_update "$1" "$(print_text update.image_not_built service "${services# }")"
}

# A database dump of what the old release left, kept in the backups folder.
back_up_database() {
    local stamp file user database
    stamp=$(date +%Y%m%d-%H%M%S)
    file=$1/$stamp-$2.sql
    user=$(read_setting DB_USERNAME)
    database=$(read_setting DB_DATABASE)
    mkdir -p "$1"
    print_text update.backing_up file "$file"
    docker compose exec -T postgres pg_dump -U "${user:-journal}" -d "${database:-journal}" > "$file" ||
        { rm -f "$file"; abort_update "$3" "$(print_text update.backup_failed)"; }
}

# Runs the new release's migrations in a one-off container of the new image, never from scratch.
migrate_database() {
    docker compose run --rm app php artisan migrate --force ||
        abort_update "$1" "$(print_text update.migration_failed folder "$2")"
}

# Ends the update while the old release still serves when the new release's own checks find a fault it ships, such as a
# service file the journal would leave out.
verify_release() {
    local problems
    problems=$(docker compose run --rm app php artisan journal:check-release 2>&1) ||
        abort_update "$1" "$(print_text update.release_refused problems "$(printf '%s' "$problems" | tr '\n' ' ')")"
}

# Has the new release's agent images built in the background; a failed start only means they build when first needed.
build_agent_images() {
    docker compose exec -T app php artisan agent-images:build || :
}

start_services() {
    local port seconds=${JOURNAL_UPDATE_WAIT:-600}
    port=$(read_setting APP_PORT)
    print_text update.restarting
    prepare_shared_folders || abort_update "$1" "$(print_text update.shared_folders_failed)" restart
    roll_app "$seconds" || abort_update "$1" "$(print_text update.app_unhealthy)" restart
    # Containers of a service the release no longer has stop and go, so a dropped service never keeps running.
    docker compose up -d --remove-orphans || abort_update "$1" "$(print_text update.services_not_started)" restart
    release_new_work
    wait_for_up "http://127.0.0.1:${port:-54700}" "$seconds" ||
        abort_update "$1" "$(print_text update.journal_silent port "${port:-54700}")" restart
}

# Starts the new app beside the running one and stops the old one once the new one is healthy, so the front door always
# has an app to pass a request to; a journal whose app does not run yet starts it with the other services.
roll_app() {
    local seconds=$1 old container
    old=$(docker compose ps -q app) || return 1
    [ -n "$old" ] || return 0
    if ! docker compose up -d --wait --wait-timeout "$seconds" --no-deps --no-recreate --scale app=2 app; then
        docker compose up -d --no-deps --no-recreate --scale app=1 app >/dev/null 2>&1 || :
        return 1
    fi
    for container in $old; do
        hand_over_requests "$container"
        docker stop "$container" >/dev/null && docker rm "$container" >/dev/null || return 1
    done
}

# Sends the requests the old app holds for the update back through the front door, which passes them to the new app.
hand_over_requests() {
    docker exec "$1" php artisan journal:hand-over >/dev/null 2>&1 || :
}

# Gives the old release back (its files and the images it was built from) and ends the update, naming what failed.
abort_update() {
    print_text update.failed reason "$2" >&2
    restore_images "$1"
    [ ! -d "$1/previous" ] || restore_previous "$1"
    print_text update.old_release_back commit "$(read_installed_commit)" >&2
    if [ -n "${3:-}" ]; then
        docker compose up -d >/dev/null 2>&1 || print_text update.services_not_restarted >&2
    fi
    release_new_work
    exit 1
}

# Tags each image the update built back to the one it replaced.
restore_images() {
    local service image
    [ -f "$1/rebuilt" ] || return 0
    while read -r service image; do
        docker tag "$image:previous" "$image" 2>/dev/null || true
    done < "$1/rebuilt"
}

fail() {
    echo "$1" >&2
    exit 1
}

main "$@"
