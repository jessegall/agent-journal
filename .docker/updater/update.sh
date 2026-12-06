#!/bin/sh
# Brings an installation up to the newest commit of its branch; the updater's loop runs it every ten seconds.
# It reads JOURNAL_ROOT, JOURNAL_BRANCH and JOURNAL_REPOSITORY, which the updater service passes on.
set -eu

main() {
    root=${JOURNAL_ROOT:?the updater names the installation folder}
    state=${JOURNAL_UPDATER_STATE:-/var/lib/journal-updater}
    running_loop=${JOURNAL_UPDATER_LOOP:-/usr/local/bin/journal-updater}
    mirror=$state/mirror.git
    export LC_ALL=C
    cd "$root"

    if [ "${1:-}" = export-change ]; then
        change_exports "$2"
        return
    fi

    bind_requested_exports
    use_resource_limits
    write_machine_mark
    write_service_logs
    write_service_usage
    if is_working_copy; then exit 0; fi

    branch=${JOURNAL_BRANCH:?the updater names the branch}
    repository=${JOURNAL_REPOSITORY:?the updater names the repository}
    newest=$(find_newest_commit)
    installed=$(read_record .installed-commit)
    failed=$(read_record .failed-commit)
    if [ "$newest" = "$installed" ] || [ "$newest" = "$failed" ]; then exit 0; fi

    echo "$(now) installing $branch $newest (installed: ${installed:-nothing})"
    fetch_commit
    extract_files
    . scripts/lib/settings.sh
    started_at=$(now)
    write_update_state building

    profiles=$(compose_profiles)
    outcome=installed
    install || outcome=failed
    "record_$outcome"
    prune_docker
    prune_agent_daemon
    [ "$outcome" = installed ]
}

# A git working copy is someone's own checkout: its folders are bound and its services reported, but no commit is ever
# written over its files.
is_working_copy() {
    [ -e .git ]
}

# An installed journal or a working copy: either has folders to bind and services to report.
has_journal() {
    [ -f .installed-commit ] || is_working_copy
}

find_newest_commit() {
    local commit
    commit=$(git ls-remote "$repository" "refs/heads/$branch" | cut -f1)
    [ -n "$commit" ] || { echo "$(now) the branch $branch is not in $repository" >&2; return 1; }
    echo "$commit"
}

# A commit is tried once: the installed one and the failed one are each kept in a file of the installation.
read_record() {
    cat "$1" 2>/dev/null || true
}

fetch_commit() {
    [ -d "$mirror" ] || git clone --quiet --bare "$repository" "$mirror"
    git -C "$mirror" fetch --quiet --force "$repository" "refs/heads/$branch:refs/heads/$branch"
}

# The commit's files are written into the folder, never checked out there; the installer's own files stay out.
extract_files() {
    git -C "$mirror" archive "$newest" -- . ':(exclude)installer' | tar -x -C "$root"
    remove_deleted_files
    remove_stray_code
    write_version_file
}

remove_deleted_files() {
    local gone
    has_installed_commit || return 0
    changed_files --no-renames --diff-filter=D | while read -r gone; do
        rm -f "$root/$gone"
    done
}

# A failed install leaves the files it extracted, and one deleted again before the next commit is in neither diff:
# every file of the code folders that the commit lacks and git does not ignore goes.
remove_stray_code() {
    local folders="app domain config routes database lang resources" kept found ignored stray
    kept=$(mktemp) found=$(mktemp) ignored=$(mktemp)
    git -C "$mirror" ls-tree -r --name-only "$newest" -- $folders | sort > "$kept"
    find $folders -type f 2>/dev/null | sort | comm -13 "$kept" - > "$found"
    git --git-dir="$mirror" --work-tree=. check-ignore --no-index --stdin < "$found" | sort > "$ignored"
    comm -23 "$found" "$ignored" | while read -r stray; do
        rm -f -- "./$stray"
    done
    rm -f -- "$kept" "$found" "$ignored"
}

# The version the journal shows: the commit, its branch and its release tag, if it has one. It lives in a folder the
# app services mount, never in an image, so a push that changes nothing else changes no image.
write_version_file() {
    local tag
    tag=$(git -C "$mirror" describe --tags --exact-match "$newest" 2>/dev/null || true)
    mkdir -p storage/installation
    printf '%s\n%s\n%s\n' "$newest" "$branch" "$tag" > storage/installation/installed-version
}

has_installed_commit() {
    [ -n "$installed" ] && git -C "$mirror" cat-file -e "$installed^{commit}" 2>/dev/null
}

# The paths that differ between the installed commit and the newest; options go to git diff.
changed_files() {
    git -C "$mirror" diff --name-only "$@" "$installed" "$newest"
}

# Matches migration paths only after Git returned a complete diff.
has_migrations() {
    local path
    while IFS= read -r path; do
        case "$path" in
            database/migrations/* | Database/Migrations/* | */database/migrations/* | */Database/Migrations/*) return 0 ;;
        esac
    done <<EOF
$1
EOF
    return 1
}

has_updater_changed() {
    ! cmp -s "$running_loop" .docker/updater/loop.sh
}

# Every step must pass for the commit to count as installed, so the steps are chained; what a build left behind is
# pruned after the install whether it passed or not.
install() {
    prune_docker &&
        build_services &&
        write_update_state installing &&
        keep_credentials_key &&
        move_sealed_credentials &&
        run_migrations &&
        restore_reset_account &&
        artisan run installation:write-resource-limits &&
        use_resource_limits &&
        forget_owner_password &&
        artisan run projects:local-provision &&
        roll_app &&
        write_update_state restarting &&
        with_export_lock install &&
        restart_changed_mounts &&
        activate_profiles &&
        build_agent_images &&
        artisan exec cache:forget installed-version &&
        check_front_door
}

use_resource_limits() {
    local limits=storage/installation/resources/compose.json
    [ -s "$limits" ] || return 0
    . scripts/lib/settings.sh
    use_compose_file "$limits"
}

restore_reset_account() {
    [ ! -f storage/installation/reset/account ] || artisan run installation:restore-reset-account
}

# The owner's password is made once by the installer and kept only as a hash; an older install kept it in .env.
forget_owner_password() {
    remove_setting JOURNAL_OWNER_PASSWORD
}

# The running engine services are on the host daemon, separate from the daemon that runs agents.
write_service_usage() {
    local target=storage/installation/service-usage.json project
    has_journal || return 0
    [ -f .docker/updater/php/service-usage.php ] || return 0
    . scripts/lib/settings.sh
    project=$(read_setting COMPOSE_PROJECT_NAME)
    [ -n "$project" ] || return 0
    write_whole "$target" php .docker/updater/php/service-usage.php "$project" "$target" || true
}

# Writes each service's last thousand log lines for the Services page.
write_service_logs() {
    local folder=storage/installation/service-logs refreshed profiles services service
    has_journal || return 0
    refreshed=$(date +%s)
    if has_current_service_logs "$folder" "$refreshed"; then return 0; fi
    . scripts/lib/settings.sh
    profiles="$(compose_profiles) --profile updater"
    mkdir -p "$folder"
    services=$(docker compose $profiles config --services)
    for service in $services; do
        write_whole "$folder/$service.log" docker compose $profiles logs --no-color --tail 1000 "$service" || return
    done
    write_whole "$folder/.refreshed" printf '%s\n' "$refreshed" "$services"
}

# Keeps a complete log snapshot for one minute while the Compose inputs stay the same.
has_current_service_logs() {
    local stamp=$1/.refreshed refreshed service input age
    [ -s "$stamp" ] || return 1
    for input in compose.yaml compose.override.yaml compose.exports.yaml .env .installed-commit; do
        [ ! "$input" -nt "$stamp" ] || return 1
    done
    {
        read -r refreshed || return 1
        case "$refreshed" in '' | *[!0-9]*) return 1 ;; esac
        age=$(($2 - refreshed))
        [ "$age" -ge 0 ] && [ "$age" -lt 60 ] || return 1
        while read -r service; do
            [ -f "$1/$service.log" ] || return 1
        done
    } < "$stamp"
}

# A folder's command checks this mark first, so run on another machine it refuses: a random id made once, and the
# installation folder's path on this machine.
write_machine_mark() {
    local folder=storage/installation
    mkdir -p "$folder"
    [ -s "$folder/machine-id" ] || od -An -tx1 -N16 /dev/urandom | tr -d ' \n' > "$folder/machine-id"
    printf '%s\n' "$root" > "$folder/root.txt"
}

# The update bar on every page reads this: the commit, its subject, the step it is at and since when; a failed one
# names the step it failed in (failed-building, failed-installing, failed-restarting).
write_update_state() {
    local subject changed_at folder=storage/installation
    subject=$(git --git-dir="$mirror" log -1 --format=%s "$newest") || return
    changed_at=$(now)
    mkdir -p "$folder"
    write_whole "$folder/update.json" php .docker/updater/php/encode-update-status.php \
        "$newest" "$subject" "$1" "$started_at" "$changed_at" "$installed"
}

# A reader never sees a half-written file: the command writes beside it, and the whole file then takes its place.
write_whole() {
    local target=$1
    shift
    "$@" > "$target.next" && mv "$target.next" "$target"
}

# A folder the owner asked for on the Projects page is bound between commits too: the export step runs again and the
# agent daemon starts on the new binds; a refused list keeps the old binds and says why in project-exports.
bind_requested_exports() {
    has_journal || return 0
    create_managed_exports 2> project-exports/refusal.txt || return 0
    [ -f project-exports/asked.list ] || return 0
    ! cmp -s project-exports/asked.list project-exports/bound.list || return 0
    [ -f .docker/updater/php/with-export-lock.php ] || return 0
    with_export_lock bind
}

# Hold the same file the worker shares from mount resolution until Docker starts the turn.
with_export_lock() {
    mkdir -p project-exports || return 1
    php .docker/updater/php/with-export-lock.php "$0" "$1"
}

change_exports() {
    local profiles snapshot PROJECT_EXPORTS_LIST
    . scripts/lib/settings.sh
    profiles=$(compose_profiles)
    if [ "$1" = bind ]; then
        can_rebind_exports || return 0
    else
        create_managed_exports || return 1
    fi

    snapshot=$(mktemp project-exports/exports.XXXXXX) || return 1
    trap "rm -f -- '$snapshot'" 0
    if [ -f project-exports/asked.list ]; then
        cp project-exports/asked.list "$snapshot" || return 1
    fi
    PROJECT_EXPORTS_LIST=$snapshot
    export PROJECT_EXPORTS_LIST

    if [ "$1" = install ]; then
        write_project_exports &&
            start_services &&
            record_bound_exports
        return
    fi

    if write_project_exports 2> project-exports/refusal.txt; then
        docker compose $profiles up -d --wait agent-docker && record_bound_exports
    fi
}

can_rebind_exports() {
    local daemon runs
    daemon=$(docker compose $profiles ps -q agent-docker) || return 1
    [ -n "$daemon" ] || return 0
    runs=$(docker compose $profiles exec -T -e DOCKER_HOST=unix:///run/agent-docker/docker.sock agent-docker \
        docker ps -q --filter label=journal.turn) || return 1
    [ -z "$runs" ]
}

# Publish exactly the list passed to Compose, even if a new request arrived while it applied the binds.
record_bound_exports() {
    [ -f project-exports/asked.list ] || return 0
    chmod 0644 "$snapshot" && mv "$snapshot" project-exports/bound.list || return 1
    rm -f project-exports/refusal.txt
}

# A folder the journal manages itself, such as a repository's clone, is made before the asked folders are bound.
create_managed_exports() {
    sh .docker/updater/create-managed-exports.sh
}

# The exported project folders bind into the agent daemon through their own override, which start_services applies.
write_project_exports() {
    sh .docker/updater/write-project-exports.sh && use_compose_file compose.exports.yaml
}

# The agent daemon is a Docker of its own: the same prune script runs inside it, pointed at its Docker, so both are
# pruned alike and the images in use with their cache stay.
prune_agent_daemon() {
    [ -n "$profiles" ] || return 0
    docker compose $profiles exec -T -e DOCKER_HOST=unix:///run/agent-docker/docker.sock agent-docker sh -s \
        < .docker/agent/prune.sh >/dev/null || return 0
}

prune_docker() {
    sh .docker/agent/prune.sh >/dev/null
}

build_services() {
    docker compose --progress=quiet build app share credentials web
}

# Sealed credentials an older install kept on the accounts volume move once into the credential service's own volume:
# a one-off container of the service's image mounts both, and only for that move.
move_sealed_credentials() {
    local accounts_volume
    [ ! -f storage/installation/credentials-moved ] || return 0
    accounts_volume="$(read_setting COMPOSE_PROJECT_NAME)_accounts-data"
    docker compose run --rm --no-deps -T --user root -v "$accounts_volume:/srv/journal/accounts" \
        --entrypoint sh credentials .docker/credentials/take-sealed-credentials.sh &&
        touch storage/installation/credentials-moved
}

# Migrations run on the new image before the switch, so the running image must still work with them.
run_migrations() {
    local changed
    if [ -z "$installed" ]; then
        artisan run migrate --force
        return
    fi

    changed=$(changed_files --diff-filter=MDR) || return
    if has_migrations "$changed"; then
        artisan run migrate:fresh --force
        return
    fi

    changed=$(changed_files) || return
    if has_migrations "$changed"; then
        artisan run migrate --force
    fi
}

# An artisan command: "run" starts a container for it, before the app runs the new commit; "exec" uses the running app.
artisan() {
    local container=$1
    shift
    case "$container" in
        run) docker compose run --rm -T app php artisan "$@" ;;
        exec) docker compose exec -T app php artisan "$@" ;;
    esac
}

# The new app container starts beside the old one, which stops only once the new one is healthy; an app image that
# came out the same as the running one is left running.
roll_app() {
    local old_container new_container
    old_container=$(docker compose ps -q app)
    [ -n "$old_container" ] || return 0
    is_app_image_new "$old_container" || return 0
    docker compose up -d --no-deps --no-recreate --scale app=2 app &&
        new_container=$(docker compose ps -q app | grep -v "$old_container") &&
        wait_healthy "$new_container" &&
        docker stop "$old_container" >/dev/null &&
        docker rm "$old_container" >/dev/null &&
        docker compose up -d --no-deps --no-recreate --scale app=1 app
}

# Whether the app image built for this commit differs from the one the running app container started on; one that
# cannot be read counts as new, so the app is never left on an old image.
is_app_image_new() {
    local running built
    running=$(docker inspect -f '{{.Image}}' "$1") || return 0
    built=$(docker image inspect -f '{{.Id}}' "$(docker compose config --images app)") || return 0
    [ "$running" != "$built" ]
}

wait_healthy() {
    local tries=0
    until [ "$(docker inspect -f '{{.State.Health.Status}}' "$1")" = healthy ]; do
        tries=$((tries + 1))
        [ "$tries" -lt 120 ] || { echo "the new app container did not become healthy"; docker rm -f "$1" >/dev/null; return 1; }
        sleep 2
    done
}

# A front door port another program of the machine took moves to the next free one, on an installation opened on
# localhost (no address is localhost too); a server keeps its port, which its own proxy points at.
start_services() {
    local tries=0
    until start_compose; do
        tries=$((tries + 1))
        [ "$tries" -lt 100 ] && is_front_door_taken || return 1
        move_front_door
    done
}

start_compose() {
    docker compose $profiles up -d --wait --wait-timeout 240 2> "$state/start-errors" && return 0
    cat "$state/start-errors" >&2
    return 1
}

is_front_door_taken() {
    grep -qE "port is already allocated|address already in use" "$state/start-errors" || return 1
    case "$(read_setting APP_URL)" in
        "" | http://localhost:* | http://127.0.0.1:*) return 0 ;;
    esac
    return 1
}

move_front_door() {
    local port
    port=$(read_setting APP_PORT)
    port=$((${port:-54700} + 1))
    set_setting APP_PORT "$port"
    set_setting APP_URL "http://localhost:$port"
    echo "$(now) another program holds the front door's port: the journal moves to http://localhost:$port"
}

# A service reads a mounted file only when it starts, and compose sees no change in it.
restart_changed_mounts() {
    local services
    has_installed_commit || return 0
    changed_files > "$state/changed-files"
    services=$(docker compose $profiles config --format json |
        php .docker/updater/php/services-mounting.php "$root" "$state/changed-files")
    [ -z "$services" ] || docker compose $profiles restart $services
}

# Its output is shown only when it fails, so a failed install says why.
# The agent daemon builds each driver's image now, so a first sign-in or session never waits on a build.
build_agent_images() {
    [ -z "$profiles" ] || artisan exec agents:build-images
}

activate_profiles() {
    local activated
    activated=$(artisan exec profile:activate 2>&1) || { printf '%s\n' "$activated"; return 1; }
}

# The journal must answer through its front door, and a page asked for over HTTPS must link its assets over HTTPS.
check_front_door() {
    local front=http://web:54700 tries=0
    until curl -fsS -o /dev/null "$front/up"; do
        tries=$((tries + 1))
        [ "$tries" -lt 30 ] || { echo "the journal does not answer at $front/up"; return 1; }
        sleep 2
    done
    if curl -fsS -H 'X-Forwarded-Proto: https' "$front/login" | grep -q 'http://[^"]*/build/'; then
        echo "the login page served over HTTPS links its assets over plain http"
        return 1
    fi
}

record_installed() {
    echo "$newest" > .installed-commit
    rm -f .failed-commit
    write_update_state done
    echo "$(now) installed $newest"
    ! has_updater_changed || replace_updater
}

record_failed() {
    local step
    echo "$newest" > .failed-commit
    step=$(php .docker/updater/php/read-update-step.php storage/installation/update.json) || return
    write_update_state "failed-$step"
    echo "$(now) $newest failed to install; the next commit is tried"
}

# A short-lived container starts the new updater: started from here, it would stop this container and itself.
replace_updater() {
    local image socket
    socket=$(read_setting JOURNAL_DOCKER_SOCKET)
    docker compose --profile updater build updater &&
        image=$(docker compose --profile updater config --images updater) &&
        docker run -d --rm --entrypoint sh -v "${socket:-/var/run/docker.sock}:/var/run/docker.sock" \
            -v "$root:$root" -w "$root" \
            "$image" -c 'sleep 2; docker compose --profile updater up -d --no-deps updater' >/dev/null
}

now() {
    date -u +%FT%TZ
}

main "$@"
