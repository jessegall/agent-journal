#!/bin/sh
# Updates this installation to the tip of its branch; run it by hand: ./update.sh
#   Builds only the images whose inputs changed, backs up the database, migrates it and restarts the services.
set -eu

main() {
    local folder installed tip work lock stopped config rebuilt
    umask 077
    folder=$(installation_folder "$0")
    cd "$folder"
    load_libraries
    require_tools
    installed=$(read_installed_commit) || fail "This folder has no .installed-commit: it was not installed with install.sh."
    work=$folder/.update/work
    lock=$folder/.update/lock
    mkdir -p "$folder/.update"
    stopped=$(cat "$lock/phase" 2>/dev/null || true)
    acquire_lock "$lock" || busy "$lock"
    # shellcheck disable=SC2064
    trap "drop_lock '$lock'" EXIT
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
    recover_interrupted_update "$work" "$installed" "$stopped"
    ensure_idle "${JOURNAL_UPDATE_WORK_WAIT:-1800}" || exit 1
    clear_work "$work"
    mark_phase "$lock" download
    tip=$(fetch_tip "$work/branch.tar.gz") || fail "The branch could not be downloaded, so nothing changed. Retry when the network is back."
    if [ "$tip" = "$installed" ]; then
        echo "Already at the newest commit: $installed"
        clear_work "$work"
        exit 0
    fi
    [ -n "$tip" ] || fail "The download holds no commit, so nothing changed."
    echo "Updating $installed to $tip"
    unpack_release "$work/branch.tar.gz" "$work/candidate"
    hold_new_work
    ensure_idle 0 || { release_new_work; exit 1; }
    echo "$tip" > "$work/target"
    mark_phase "$lock" "swap to $tip"
    swap_in_candidate "$work"
    allow_live_origins
    config=$(docker compose config) || abort_update "$work" "Compose does not accept the new release's compose.yaml."
    rebuilt=$(changed_images "$config" "$work/previous")
    mark_phase "$lock" "build $tip"
    build_images "$work" "$rebuilt"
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
    echo "Updated to $tip"
    exit 0
}

# Ends the update with a reason unless no work runs within the given seconds; nothing has changed when it does.
ensure_idle() {
    local answer status=0
    answer=$(wait_for_idle_journal "$1") || status=$?
    case $status in
        0) return 0 ;;
        1) echo "Work still runs, so nothing changed: $answer. Run the update again once it has ended." >&2 ;;
        *) echo "The journal could not say whether work runs, so nothing changed: $answer. Start it with docker compose up -d, then run the update again." >&2 ;;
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

# Starts no new work while the files are exchanged: the journal takes no request and runs no queued job.
hold_new_work() {
    docker compose exec -T app php artisan down >/dev/null || fail "The journal could not stop taking new work, so nothing changed."
}

# Lets the journal take work again; a journal that does not run has nothing to let go.
release_new_work() {
    docker compose exec -T app php artisan up >/dev/null 2>&1 || true
}

# The installation folder is where this script lies.
installation_folder() {
    (cd "$(dirname "$1")" && pwd)
}

# The shell code the update shares with the installer comes from the installation's own scripts.
load_libraries() {
    local library
    for library in settings installation release lock fingerprint; do
        # shellcheck disable=SC1090
        . "scripts/lib/$library.sh"
    done
    # shellcheck disable=SC1091
    . resources/terminal/lib/texts.sh
}

require_tools() {
    local tool
    for tool in curl tar gzip head grep sed find sort cksum cat mv rm mkdir date; do
        command -v "$tool" >/dev/null 2>&1 || fail "$tool is needed to update the journal: install it first."
    done
    command -v docker >/dev/null 2>&1 || fail "Docker is needed: install Docker Desktop or Docker Engine first."
    docker info --format '{{.ServerVersion}}' >/dev/null 2>&1 || fail "Docker does not answer: start Docker, then run this again."
}

# The branch's tip commit: the tarball is kept in the work folder and the commit is read from it.
fetch_tip() {
    local repository=${JOURNAL_REPOSITORY:-https://github.com/jessegall/agent-journal} branch=${JOURNAL_BRANCH:-version-6}
    mkdir -p "$(dirname "$1")"
    download_release "$repository" "$branch" "$1" || return 1
    commit_of_release "$1"
}

busy() {
    echo "Another update is running (process $(cat "$1/pid")): wait for it, then run this again." >&2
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
    [ -z "$3" ] || echo "An earlier update stopped at: $3. The installed commit is $2."
    target=$(cat "$1/target" 2>/dev/null || true)
    if [ -n "$target" ] && [ "$target" = "$2" ]; then
        clear_work "$1"
    elif [ -d "$1/previous" ]; then
        restore_images "$1"
        restore_previous "$1"
        docker compose up -d >/dev/null 2>&1 || echo "The old services could not be restarted: run docker compose up -d." >&2
    fi
    [ -z "$3" ] || release_new_work
}

# Puts the work folder's previous release back in place of the candidate that was swapped in.
restore_previous() {
    local entry
    mkdir -p "$1/failed"
    for entry in $(releases_entries .); do
        mv -- "$entry" "$1/failed/"
    done
    for entry in $(releases_entries "$1/previous"); do
        mv -- "$1/previous/$entry" .
    done
    rm -rf "$1/previous"
}

# Prints the names in a folder that belong to a release and not to the installation's owner.
releases_entries() {
    local path
    for path in "$1"/* "$1"/.[!.]*; do
        [ -e "$path" ] || [ -L "$path" ] || continue
        is_kept "$(basename "$path")" || basename "$path"
    done
}

is_kept() {
    kept_entries | grep -qx -- "$1"
}

# Moves the old release's files into previous and the candidate's into place; the kept entries stay where they are.
swap_in_candidate() {
    local entry
    mkdir "$1/previous"
    for entry in $(releases_entries .); do
        mv -- "$entry" "$1/previous/"
    done
    for entry in $(releases_entries "$1/candidate"); do
        mv -- "$1/candidate/$entry" .
    done
    add_missing_entries "$1/candidate"
}

# The release's folders the installation keeps, such as storage, may hold new empty skeleton folders: add what is
# not there yet, never replacing a file.
add_missing_entries() {
    local entry
    for entry in $(kept_entries); do
        [ -e "$1/$entry" ] || continue
        [ -e "$entry" ] || { mv -- "$1/$entry" "$entry"; continue; }
        # An existing file is never replaced, which cp -n reports as a failure on some systems.
        cp -Rn "$1/$entry/." "$entry/" 2>/dev/null || true
    done
}

# Prints the image of each service whose build inputs changed, as "service image" lines, comparing the new release
# with the previous one.
changed_images() {
    local previous=$2 service image context ignored
    ignored=$(kept_entries)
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
    local service image
    while read -r service image; do
        [ -n "$service" ] || continue
        echo "$service $image" >> "$1/rebuilt"
        docker tag "$image" "$image:previous" 2>/dev/null || true
        echo "Building $service"
        docker compose build "$service" || abort_update "$1" "The $service image did not build."
    done <<EOF_IMAGES
$2
EOF_IMAGES
    [ -n "$2" ] || echo "No image changed: nothing to build."
}

# A database dump of what the old release left, kept in the backups folder.
back_up_database() {
    local stamp file user database
    stamp=$(date +%Y%m%d-%H%M%S)
    file=$1/$stamp-$2.sql
    user=$(read_setting DB_USERNAME)
    database=$(read_setting DB_DATABASE)
    mkdir -p "$1"
    echo "Backing up the database to $file"
    docker compose exec -T postgres pg_dump -U "${user:-journal}" -d "${database:-journal}" > "$file" ||
        { rm -f "$file"; abort_update "$3" "The database could not be backed up, so it was not migrated."; }
}

# Runs the new release's migrations in a one-off container of the new image, never from scratch.
migrate_database() {
    docker compose run --rm app php artisan migrate --force ||
        abort_update "$1" "The migration failed. The database backup is in $2."
}

# Has the new release's agent images built in the background; a failed start only means they build when first needed.
build_agent_images() {
    docker compose exec -T app php artisan agent-images:build || :
}

start_services() {
    local port seconds=${JOURNAL_UPDATE_WAIT:-600}
    port=$(read_setting APP_PORT)
    echo "Restarting the services"
    prepare_backups_folder || abort_update "$1" "The backups folder could not be made." restart
    roll_app "$seconds" || abort_update "$1" "The new app did not become healthy." restart
    docker compose up -d || abort_update "$1" "The services did not start." restart
    release_new_work
    wait_for_up "http://127.0.0.1:${port:-54700}" "$seconds" ||
        abort_update "$1" "The journal does not answer at port ${port:-54700} after the update." restart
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
        docker stop "$container" >/dev/null && docker rm "$container" >/dev/null || return 1
    done
}

# Gives the old release back (its files and the images it was built from) and ends the update, naming what failed.
abort_update() {
    echo "Update failed: $2" >&2
    restore_images "$1"
    [ ! -d "$1/previous" ] || restore_previous "$1"
    echo "The installed commit is still $(read_installed_commit); the files are the old release again." >&2
    if [ -n "${3:-}" ]; then
        docker compose up -d >/dev/null 2>&1 || echo "The old services could not be restarted: run docker compose up -d." >&2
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
