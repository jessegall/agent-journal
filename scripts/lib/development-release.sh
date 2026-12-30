#!/bin/sh
# Prepares and switches between the per-commit checkouts of a development journal.

# Builds the services whose images hold code of their own from the installed checkout and starts those that changed anew.
# The running front door goes on where it can, as every page waits while its container is made:
#   renew_built_services <checkout> [checkout before]
renew_built_services() {
    local checkout=$1 before=${2:-} services service key started=
    services=$(development_compose "$checkout" config --services) || return 1
    set --
    for service in $services; do
        case $service in
            web)
                set -- "$@" "$service"
                is_same_front_door "$checkout" "$before" || started="$started $service"
                ;;
            # Connections run the image of the hooks and signals share the network of the front door, so both start anew.
            connections|signals) started="$started $service" ;;
            *)
                ! has_built_image "$service" || {
                    set -- "$@" "$service"
                    started="$started $service"
                }
                ;;
        esac
    done
    [ "$#" -gt 0 ] || return 0
    key=$(read_github_key) || key=
    JOURNAL_GITHUB_KEY=$key candidate_compose "$checkout" build "$@" || return 1
    [ -n "$started" ] || return 0
    # The names of the services are words of their own.
    # shellcheck disable=SC2086
    candidate_compose "$checkout" up -d --no-deps --no-build $started
}

# Whether the running front door can go on in the new checkout: the same base image, and the same journal.definition label
# in its Dockerfile. Its settings are loaded while it runs. Raise the label when a page needs the new definition of web.
is_same_front_door() {
    local new old
    [ -n "$2" ] || return 1
    new=$(print_front_door "$1") && old=$(print_front_door "$2") && [ "$new" = "$old" ]
}

# Prints what a front door has to be made anew for.
print_front_door() { grep '^FROM \|^LABEL journal.definition=' "$1/.docker/web/Dockerfile"; }

# Compares service names and starts the additions on their candidate definitions, leaving running containers alone. One
# with an image of its own is left to renew_built_services, which builds that image first.
start_added_services() {
    local checkout=$1 before=$2 old new service newline='
'
    shift 2
    old=$(previous_services "$checkout" "$before") || return 1
    new=$(development_compose "$checkout" config --services) || return 1
    for service in $new; do
        case "$newline$old$newline" in
            *"$newline$service$newline"*) ;;
            *) has_built_image "$service" || set -- "$@" "$service" ;;
        esac
    done
    [ "$#" -eq 0 ] || development_compose "$checkout" up -d --no-deps --no-recreate --no-build "$@"
}

# Whether the image of the service is built from the checkout for this service alone.
has_built_image() { case $1 in web|credentials|hooks|tunnel|artifact-viewer) ;; *) return 1 ;; esac; }

# Reads the previous release's Compose service names with the same project settings.
previous_services() (
    local copies
    copies=$(mktemp -d "${TMPDIR:-/tmp}/journal-compose.XXXXXX") || return 1
    trap 'rm -rf -- "$copies"' 0
    git -C "$1" show "$2:compose.yaml" > "$copies/compose.yaml" || return 1
    git -C "$1" show "$2:compose.override.yaml" > "$copies/compose.override.yaml" 2>/dev/null ||
        printf 'services: {}\n' > "$copies/compose.override.yaml"
    development_compose "$copies" config --services
)

# Resolves the release's service definitions with the existing project's settings and volume paths.
development_compose() {
    local checkout=$1
    shift
    [ "$checkout" != "$PWD" ] || checkout=.
    docker compose --project-directory . -f "$checkout/compose.yaml" -f "$checkout/compose.override.yaml" "$@"
}

# Runs the Docker update in a separate process while the machine reports its status.
apply_development_release() {
    local request=$2/development-release work=$2/development-work running
    [ -s "$request" ] || return 0
    mkdir -p "$work" || return 0
    if [ -r "$work/runner" ] && read -r running < "$work/runner" && kill -0 "$running" 2>/dev/null; then
        return 0
    fi
    (cd "$1" && run_development_release "$2" "$work" "$request") &
    printf '%s\n' "$!" > "$work/runner"
}

# Prepares the new checkout privately, commits the handover and moves the remaining services after the app answers.
run_development_release() {
    local updates=$1 work=$2 request=$3 installed commit releases source target started old
    umask 077
    read -r installed commit < "$request" || return 1
    is_release_commit "$commit" || return 1
    releases=$(read_setting JOURNAL_RELEASES_FOLDER)
    [ -n "$releases" ] && [ -d "$releases" ] || return 1
    source=$(read_setting JOURNAL_SOURCE_FOLDER)
    [ -n "$source" ] && [ -d "$source" ] || return 1
    if [ -s "$work/source" ]; then
        read -r source < "$work/source" || return 1
    else
        printf '%s\n' "$source" > "$work/source" || return 1
    fi
    target=$releases/$commit
    started=$(date +%s)

    record_original_app || return 1
    old=$(cat "$work/old")
    if [ ! -s "$work/commit" ] && ! stage_development_release; then
        reject_development_release
        return 1
    fi
    release_step restart finish_development_release || return 1
    write_status "$updates" "$commit" "$commit" no updated "" "$started" "$commit" "$(date +%s)"
    report_development_release "$(cat "$work/candidate")"
    rm -f "$request"
    rm -rf "$work"
}

# Records the app that must keep answering until the candidate has passed its own check.
record_original_app() {
    local app
    [ -s "$work/old" ] && return 0
    app=$(docker compose ps -q app) || return 1
    case $app in ''|*[!0-9a-f]*) return 1 ;; esac
    printf '%s\n' "$app" > "$work/old"
}

# Verifies that an update target names a full Git object in the project.
is_release_commit() {
    case $1 in ''|*[!0-9a-f]*) return 1 ;; esac
    [ "${#1}" -eq 40 ] && git cat-file -e "$1^{commit}"
}

# Stages the checkout, checks its server and database, then writes the point after which recovery moves forward.
stage_development_release() {
    if [ ! -f "$work/prepared" ]; then
        [ ! -d "$target" ] || rm -rf "$target" || return 1
        release_step build prepare_development_checkout "$source" "$target" "$commit" || return 1
        touch "$work/prepared" || return 1
    fi
    release_step build prepare_development_viewer "$target" || return 1
    release_step build start_development_app || return 1
    release_step install migrate_development_release || return 1
    printf '%s\n' "$commit" > "$work/commit.new" && mv -f "$work/commit.new" "$work/commit"
}

# Gives the viewer its password and settings before the new app starts, which reads the viewer's number.
prepare_development_viewer() {
    write_viewer_password && switch_viewer_service_on && write_viewer_build "$1"
}

# Starts an additional app with the candidate's checkout and waits for that container's health check.
start_development_app() {
    local host apps next seconds=${UPDATER_RESTART_SECONDS:-60}
    host=$(app_hostname "$old") || return 1
    point_front_door "$host" || return 1
    touch "$work/pinned" || return 1
    candidate_compose "$target" up -d --wait --wait-timeout "$seconds" --no-deps --no-recreate --scale app=2 app ||
        return 1
    apps=$(candidate_compose "$target" ps -q app) || return 1
    next=$(other_app "$old" "$apps") || return 1
    host=$(app_hostname "$next") || return 1
    log_development_overlap "$old" "$next"
    print_door_settings "$target/.docker/web" |
        docker compose exec -T -e "JOURNAL_APP_HOST=$host" web caddy adapt \
            --config - --adapter caddyfile --validate >/dev/null || return 1
    printf '%s\n' "$next" > "$work/candidate"
}

# Records how much cgroup memory the two running app containers use during their overlap.
log_development_overlap() {
    local old_bytes next_bytes
    old_bytes=$(docker exec "$1" cat /sys/fs/cgroup/memory.current 2>/dev/null) || return 0
    next_bytes=$(docker exec "$2" cat /sys/fs/cgroup/memory.current 2>/dev/null) || return 0
    print_text update.overlap_memory old "$old_bytes" next "$next_bytes"
}

# Runs the migrations in the new container, and again when they met a change of the running journal: those that are done
# stay done.
migrate_beside_running_journal() {
    local tries=1 status output
    while :; do
        status=0
        output=$(docker exec "$1" php artisan migrate --force 2>&1) || status=$?
        printf '%s\n' "$output"
        [ "$status" -ne 0 ] || return 0
        case $output in *'SQLSTATE[40'*) ;; *) return "$status" ;; esac
        [ "$tries" -lt 5 ] || return "$status"
        tries=$((tries + 1))
    done
}

# Runs the migration with only the request hold its schema changes require.
migrate_development_release() {
    local candidate
    candidate=$(cat "$work/candidate")
    if ! docker exec "$candidate" php artisan migrate:status --pending=1; then
        back_up_development_database || return 1
        prepare_viewer_login || return 1
    fi
    if docker exec "$candidate" php artisan journal:migrations-can-roll; then
        print_text update.rolling
    else
        print_text update.holding
        touch "$work/held" || return 1
        docker exec "$candidate" php artisan down || return 1
    fi
    migrate_beside_running_journal "$candidate" || return 1
    docker exec "$candidate" curl -fsS -o /dev/null http://127.0.0.1:54706/up || return 1
    print_text update.app_ready
}

# Preserves a backup before the candidate can change the development database.
back_up_development_database() {
    local file
    [ ! -f "$work/backup" ] || return 0
    mkdir -p backups || return 1
    file=backups/$(date +%Y%m%d-%H%M%S)-$installed.sql
    # The options are words of their own.
    # shellcheck disable=SC2086
    docker compose exec -T postgres sh -c 'pg_dump --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" "$@"' sh \
        $DUMP_WITHOUT_LINKS > "$file" || {
        rm -f "$file"
        return 1
    }
    pack_dump "$file" || return 1
    touch "$work/backup"
}

# Changes the route first, drains the original server and then moves the other services that are ready to move.
finish_development_release() {
    local candidate host
    candidate=$(cat "$work/candidate")
    host=$(app_hostname "$candidate") || return 1
    point_development_door "$host" || return 1
    if [ -f "$work/held" ]; then
        docker exec "$old" php artisan journal:hand-over >/dev/null 2>&1 || :
    fi
    remove_app "$old" || return 1
    if [ -f "$work/held" ]; then
        docker exec "$candidate" php artisan up || return 1
        rm -f "$work/held"
    fi
    point_development_door app || return 1
    cp -Rp "$target/.docker/web/." "$releases/.web/" || return 1
    write_development_checkout "$target" "$releases" || return 1
    printf '%s\n' "$commit" > "$updates/development-current.new" || return 1
    mv -f "$updates/development-current.new" "$updates/development-current" || return 1
    start_development_workers || return 1
    record_retired_checkout || return 1
    printf '%s\n' "$commit" > "$updates/development-turns"
}

# Reloads the front door with the candidate's configuration and the selected app address.
point_development_door() {
    print_door_settings "$target/.docker/web" |
        docker compose exec -T -e "JOURNAL_APP_HOST=$1" web caddy reload \
            --address "unix/$FRONT_DOOR_SOCKET" --config - --adapter caddyfile
}

# Prints the settings of the front door with each file they import in its place: the running door has only its own files.
#   print_door_settings <folder of the settings>
print_door_settings() {
    local line
    while IFS= read -r line || [ -n "$line" ]; do
        case $line in
            'import '*)
                if [ -f "$1/${line#import }" ]; then
                    cat "$1/${line#import }"
                    continue
                fi
                ;;
        esac
        printf '%s\n' "$line"
    done < "$1/Caddyfile"
}

# Moves the normal workers after pages and tools use the new checkout.
start_development_workers() {
    candidate_compose "$target" up -d --no-deps \
        queue scheduler background signal-listener images copies long checks signins updater || return 1
    if ! git diff --quiet "$installed" "$commit" -- composer.lock config/reverb.php routes/channels.php; then
        candidate_compose "$target" up -d --no-deps reverb || return 1
    fi
    start_added_services "$target" "$installed" || return 1
    # The journal needs the Docker of agents also when it was never started or was stopped; a running one is left.
    candidate_compose "$target" up -d --no-deps --no-recreate --no-build agent-docker || :
    # The new server answers already, so an image that does not build leaves the update standing.
    renew_built_services "$target" "$source" || :
}

# Replaces the dispatcher only after its current turns have all finished.
apply_development_turns() (
    local request=$2/development-turns current desired
    [ -s "$request" ] || return 0
    cd "$1" || return 0
    read -r desired < "$request" || return 0
    read -r current < "$2/development-current" || return 0
    [ "$desired" = "$current" ] || return 0
    docker compose exec -T turns test -f /tmp/journal-turns-drained >/dev/null 2>&1 || return 0
    current=$(read_setting JOURNAL_SOURCE_FOLDER)
    candidate_compose "$current" up -d --no-deps turns >> "$2/last.log" 2>&1 || return 0
    rm -f "$request"
    clean_retired_checkouts "$2"
)

# Records only a checkout made by the release updater for removal when its last service stops.
record_retired_checkout() {
    [ "$source" = "$releases/$installed" ] || return 0
    is_release_commit "$installed" || return 1
    mkdir -p "$updates/development-retired" || return 1
    printf '%s\n' "$source" > "$updates/development-retired/$installed"
}

# Removes retired checkouts once no container still uses their code.
clean_retired_checkouts() {
    local entry path bound root
    root=$(read_setting JOURNAL_RELEASES_FOLDER)
    for entry in "$1"/development-retired/*; do
        [ -f "$entry" ] || continue
        read -r path < "$entry" || continue
        [ "$path" = "$root/${entry##*/}" ] || continue
        bound=$(docker ps -aq --filter "volume=$path") || continue
        [ -z "$bound" ] || continue
        rm -rf "$path" && rm -f "$entry"
    done
}

# Gives a candidate that never took traffic back, without undoing database writes.
reject_development_release() {
    local app apps
    if [ -f "$work/pinned" ]; then
        apps=$(docker compose ps -a -q app) || return 1
        for app in $apps; do
            [ "$app" = "$old" ] || remove_app "$app" || return 1
        done
        point_front_door app || return 1
    fi
    if [ -f "$work/held" ]; then
        docker exec "$old" php artisan up || return 1
    fi
    write_viewer_build "$source"
    write_status "$updates" "$installed" "$commit" no failed install "$started" "$commit" "$(date +%s)"
    report_development_release "$old"
    rm -f "$request"
    rm -rf "$work"
}

# Updates the screen at each step and keeps its status current while that step works.
release_step() {
    local step=$1 report=$old
    shift
    [ ! -s "$work/candidate" ] || report=$(cat "$work/candidate")
    write_status "$updates" "$installed" "$commit" yes running "$step" "$started" "$commit"
    report_development_release "$report"
    "$@" >> "$updates/last.log" 2>&1 &
    wait_with_status "$!" "$updates" "$installed" "$commit" yes running "$step" "$started" "$commit"
}

# Notifies open pages of the status that was just written.
report_development_release() {
    docker exec "$1" php artisan journal:update-reported >/dev/null 2>&1 || :
}

# Gives a new checkout its own packages, page files and Data structures before it can take a request.
prepare_development_checkout() (
    local old=$1 target=$2 commit=$3
    # Images are built from this folder, and what runs in them is another user than who made it.
    umask 022
    git clone --quiet --local --no-checkout . "$target" || return 1
    git -C "$target" checkout --quiet --detach "$commit" || return 1
    ln -s /app/storage/installation/development/.env "$target/.env" || return 1
    (umask 077; share_development_settings) || return 1

    if [ -d "$old/vendor" ]; then
        copy_release_files "$old/vendor" "$target/vendor" || return 1
    fi
    if [ -d "$old/public/build" ]; then
        copy_release_files "$old/public/build" "$target/public/build" || return 1
    fi
    if [ -f "$old/bootstrap/cache/served-page-files" ]; then
        mkdir -p "$target/bootstrap/cache" || return 1
        cp -p "$old/bootstrap/cache/served-page-files" "$target/bootstrap/cache/served-page-files" || return 1
    fi

    prepare_release_packages "$old" "$target" || return 1
    candidate_compose "$target" run --rm --no-deps -T updater \
        sh .docker/dev/prepare-release.sh "$commit" || return 1
    printf '%s\n' "$commit" > "$target/.installed-commit"
)

# Keeps one environment file for the checkouts while leaving the project's settings at their usual address.
share_development_settings() {
    local shared=storage/installation/development/.env next=.env.development
    if [ -L .env ] && [ "$(readlink .env)" = "$shared" ]; then
        [ -f "$shared" ]
        return $?
    fi
    mkdir -p "$(dirname "$shared")" || return 1
    ln -s "$shared" "$next" || return 1
    if ln -L .env "$shared.new" && mv -f "$shared.new" "$shared" && mv -f "$next" .env; then
        return 0
    fi
    rm -f "$next" "$shared.new"
    return 1
}

# Copies a tree with shared disk blocks on systems that provide the operation.
copy_release_files() {
    if [ "$(uname -s)" = Darwin ]; then
        cp -cRp "$1" "$2" || { mkdir -p "$2" && cp -Rp "$1/." "$2/"; }
    elif ! cp -a --reflink=auto "$1" "$2" 2>/dev/null; then
        mkdir -p "$2" && cp -Rp "$1/." "$2/"
    fi
}

# Keeps the checkout and its releases directory in the project's shared settings.
write_development_checkout() {
    local settings=.env
    if [ -L "$settings" ]; then
        settings=$(readlink "$settings") || return 1
    fi
    cp -p "$settings" "$settings.next" || return 1
    sed '/^JOURNAL_SOURCE_FOLDER=/d; /^JOURNAL_RELEASES_FOLDER=/d; /^JOURNAL_WEB_FOLDER=/d' "$settings" \
        > "$settings.next" || return 1
    if [ -n "$1" ]; then
        printf 'JOURNAL_SOURCE_FOLDER=%s\nJOURNAL_RELEASES_FOLDER=%s\nJOURNAL_WEB_FOLDER=%s\n' "$1" "$2" "$2/.web" \
            >> "$settings.next" || return 1
    fi
    mv -f "$settings.next" "$settings"
}

# Installs packages only when the old checkout cannot supply the locked versions.
prepare_release_packages() {
    local current
    if [ -f "$2/vendor/autoload.php" ] && cmp -s "$1/composer.lock" "$2/composer.lock"; then
        return 0
    fi
    current=$(docker compose ps -q app) || return 1
    docker exec "$current" php artisan journal:github-key 2>/dev/null |
        candidate_compose "$2" run --rm --no-deps -T updater \
            nice -n 19 sh .docker/app/install-packages.sh /dev/stdin --no-interaction --quiet
}

# Uses the candidate's service definitions and copy of the code with the existing Compose project and storage.
candidate_compose() {
    local source=$1
    shift
    JOURNAL_SOURCE_FOLDER=$source development_compose "$source" "$@"
}

# Moves what a checkout kept about its releases, and its hot reload switch, out of storage/installation/updates. A
# development checkout is the journal's to write anyway: adopt_development_state <folder of the journal>
adopt_development_state() {
    local earlier=$1/storage/installation/updates reports=$1/storage/installation/reports name
    for name in development-current development-turns development-release development-services development-work development-retired; do
        [ ! -e "$earlier/$name" ] || [ -L "$earlier/$name" ] || [ -e "$reports/$name" ] || mv "$earlier/$name" "$reports/$name"
    done
    [ ! -f "$earlier/hot-reload" ] || [ -L "$earlier/hot-reload" ] || [ -e "$1/storage/installation/requests/hot-reload" ] ||
        cp "$earlier/hot-reload" "$1/storage/installation/requests/hot-reload" 2> /dev/null || :
}
