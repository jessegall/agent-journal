#!/bin/sh
# Prepares and switches between the per-commit checkouts of a development journal.

# How often a step that fails is run before the update is given up.
MOST_RELEASE_ATTEMPTS=3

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
            # Signals share the network of the front door, so they start anew.
            signals) started="$started $service" ;;
            *)
                # Compose makes a service anew only when its image or definition differs.
                if has_built_image "$service"; then
                    set -- "$@" "$service"
                    started="$started $service"
                elif has_shared_built_image "$service"; then
                    started="$started $service"
                fi
                ;;
        esac
    done
    [ "$#" -gt 0 ] || return 0
    take_ready_images "$checkout" "$@"
    if [ -n "$UNBUILT" ]; then
        note_wait "$(print_text update.waits_images services "$UNBUILT")"
        key=$(read_github_key) || key=
        # The names of the services are words of their own.
        # shellcheck disable=SC2086
        JOURNAL_GITHUB_KEY=$key candidate_compose "$checkout" build $UNBUILT || return 1
    fi
    check_development_programs "$checkout" "$@" || return 1
    [ -n "$started" ] || return 0
    note_wait "$(print_text update.waits_services services "${started# }")"
    # The names of the services are words of their own.
    # shellcheck disable=SC2086
    candidate_compose "$checkout" up -d --no-deps --no-build $started
}

# Fails, with the reason, when an image built or taken for a service holds a program made from other files than the
# checkout's, so the running ones stay: check_development_programs <checkout> <service>...
check_development_programs() {
    local checkout=$1 definitions service image status
    shift
    [ -f "$checkout/rust/sources.sh" ] || return 0
    definitions=$(print_image_definitions "$checkout" "$@") || return 1
    for service; do
        image=$(printf '%s\n' "$definitions" | find_image "$service")
        status=0
        check_program_sources "$checkout" "$service" "$image" run_in_docker_image || status=$?
        case $status in
            0) ;;
            1) print_text update.program_other_sources program "$OTHER_PROGRAM" >&2 && return 1 ;;
            *) print_text update.programs_not_checked >&2 && return 1 ;;
        esac
    done
}

# Compares service names and starts the additions on their candidate definitions, leaving running containers alone. One
# that runs an image built from the checkout is left to renew_built_services, which builds that image first.
start_added_services() {
    local checkout=$1 before=$2 old new service newline='
'
    shift 2
    old=$(previous_services "$checkout" "$before") || return 1
    new=$(development_compose "$checkout" config --services) || return 1
    for service in $new; do
        case "$newline$old$newline" in
            *"$newline$service$newline"*) ;;
            *) has_built_image "$service" || has_shared_built_image "$service" || set -- "$@" "$service" ;;
        esac
    done
    [ "$#" -eq 0 ] || development_compose "$checkout" up -d --no-deps --no-recreate --no-build "$@"
}

# Whether the image of the service is built from the checkout for this service alone.
has_built_image() { case $1 in web|credentials|hooks|tunnel|artifact-viewer) ;; *) return 1 ;; esac; }

# Whether the service runs the image built for another one: that of the hooks or of the artifact viewer.
has_shared_built_image() { case $1 in connections|demos|file-edits|guest-chat) ;; *) return 1 ;; esac; }

# Reads the previous release's Compose service names with the same project settings.
previous_services() { previous_compose "$1" "$2" config --services; }

# Runs Compose on the definitions of an earlier commit: previous_compose <checkout> <commit> <command...>
previous_compose() (
    local copies
    copies=$(mktemp -d "${TMPDIR:-/tmp}/journal-compose.XXXXXX") || return 1
    trap 'rm -rf -- "$copies"' 0
    git -C "$1" show "$2:compose.yaml" > "$copies/compose.yaml" || return 1
    git -C "$1" show "$2:compose.override.yaml" > "$copies/compose.override.yaml" 2>/dev/null ||
        printf 'services: {}\n' > "$copies/compose.override.yaml"
    shift 2
    development_compose "$copies" "$@"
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

# Prepares the new checkout privately, then leaves the rest of the update to that checkout's own scripts, as those in
# memory may know less than the release that comes in asks: run_development_release <reports> <work folder> <request>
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
    if [ ! -f "$work/prepared" ] && [ ! -s "$work/commit" ] && ! prepare_release_checkout; then
        reject_development_release install
        return 1
    fi
    # The checkout's script runs this again with its own functions. A commit without one goes on with these.
    if [ -z "${RUNS_CHECKOUT_SCRIPTS:-}" ] && [ -f "$target/scripts/development-release.sh" ]; then
        sh "$target/scripts/development-release.sh" "$updates" "$work" "$request"
        return
    fi
    complete_development_release
}

# Makes the new checkout anew; a folder an update left half made is removed first.
prepare_release_checkout() {
    [ ! -d "$target" ] || rm -rf "$target" || return 1
    release_step build prepare_development_checkout "$source" "$target" "$commit" || return 1
    touch "$work/prepared"
}

# Does everything after the new checkout stands, and gives the update up once it failed too often.
complete_development_release() {
    if [ ! -s "$work/commit" ] && ! stage_development_release; then
        reject_development_release install || count_failed_attempt install
        return 1
    fi
    release_step restart finish_development_release || { count_failed_attempt restart; return 1; }
    write_status "$updates" "$commit" "$commit" no updated "" "$started" "$commit" "$(date +%s)" "" yes
    report_development_release "$(cat "$work/candidate")"
    rm -f "$request"
    rm -rf "$work"
}

# Counts the failures in a row and gives the update up at the last one, so it never goes round without end:
#   count_failed_attempt <step>
count_failed_attempt() {
    local attempts
    attempts=$(cat "$work/failures" 2> /dev/null) || attempts=0
    attempts=$((attempts + 1))
    printf '%s\n' "$attempts" > "$work/failures"
    [ "$attempts" -lt "$MOST_RELEASE_ATTEMPTS" ] || give_up_development_release "$1"
}

# Goes back to the version before while its app still runs; once that is gone, the one coming in stays as it got:
#   give_up_development_release <step>
give_up_development_release() {
    local reason state
    # The last line the failed step printed is what the journal shows as the reason.
    reason=$(grep -v '^[[:space:]]*$' "$updates/last.log" 2> /dev/null | tail -n 1 | cut -c 1-200)
    state=$(docker inspect --format '{{.State.Status}}' "$old" 2> /dev/null) || state=
    if [ "$state" = running ]; then
        restore_old_workers
        reject_development_release "$1" "$reason"
        return
    fi
    keep_new_release "$1" "$reason"
}

# Ends the update on the new version, whose app answers, and says it did not finish: keep_new_release <step> <reason>
keep_new_release() {
    write_development_checkout "$target" "$releases" || :
    printf '%s\n' "$commit" > "$updates/development-current.new" &&
        mv -f "$updates/development-current.new" "$updates/development-current" || :
    write_status "$updates" "$commit" "$commit" no failed "$1" "$started" "$commit" "$(date +%s)" "reason=$2"
    report_development_release "$(cat "$work/candidate")"
    rm -f "$request"
    rm -rf "$work"
}

# Removes the workers started beside the old ones and starts the old ones again. An old turn dispatcher that was told to
# take nothing new stays so, and one of the old release starts beside it.
restore_old_workers() {
    local service before container count
    [ -f "$work/old-workers" ] || return 0
    for service in $WORKERS_BESIDE; do
        before=$(print_old_workers "$work" "$service")
        [ -n "$before" ] || continue
        # The container ids are words of their own.
        # shellcheck disable=SC2086
        before=" $(echo $before) "
        count=0
        for container in $(candidate_compose "$target" ps -a -q "$service"); do
            case $before in
                *" $container "*) count=$((count + 1)) ;;
                *) remove_container "$container" || : ;;
            esac
        done
        if [ "$service" = turns ] && [ -f "$work/moved" ]; then
            add_beside turns $((count + 1)) "$before" candidate_compose "$source" > /dev/null || :
            continue
        fi
        for container in $before; do
            docker start "$container" > /dev/null 2>&1 || :
        done
    done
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

# Checks the new checkout's server and database, then writes the point after which recovery moves forward.
stage_development_release() {
    release_step build prepare_development_viewer "$target" || return 1
    release_step build prepare_demo_sockets candidate_compose "$target" || return 1
    release_step build start_development_app || return 1
    release_step install migrate_development_release || return 1
    printf '%s\n' "$commit" > "$work/commit.new" && mv -f "$work/commit.new" "$work/commit"
}

# Gives the viewer its password and settings before the new app starts, which reads the viewer's number.
prepare_development_viewer() {
    write_viewer_password && switch_viewer_service_on && switch_demos_on && write_viewer_build "$1"
}

# Starts an additional app with the candidate's checkout and waits for that container's health check.
start_development_app() {
    local host apps next wanted=1 seconds=${UPDATER_RESTART_SECONDS:-60}
    host=$(app_hostname "$old") || return 1
    point_front_door "$host" || return 1
    touch "$work/pinned" || return 1
    remove_stopped app candidate_compose "$target" || return 1
    ! docker inspect --format '{{.Id}}' "$old" >/dev/null 2>&1 || wanted=2
    start_beside app "$wanted" "$old" "$seconds" candidate_compose "$target" || return 1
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
    migrate_beside_running_journal docker exec "$candidate" || return 1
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

# Switches over to the new app unless an earlier attempt did, then moves what is left to move. What the new services
# read is made first, as an update staged by an older script lacks some of it.
finish_development_release() {
    prepare_development_viewer "$target" && prepare_viewer_login && prepare_demo_sockets candidate_compose "$target" ||
        return 1
    [ -f "$work/switched" ] || switch_development_release || return 1
    start_development_workers
}

# Starts the new workers, changes the route and drains the original server. While requests are held nothing takes a
# job, so the workers move after the requests go on.
switch_development_release() {
    local candidate host
    candidate=$(cat "$work/candidate")
    host=$(app_hostname "$candidate") || return 1
    [ -f "$work/held" ] || move_development_workers || return 1
    point_front_door "$host" "$target/.docker/web" || return 1
    if [ -f "$work/held" ]; then
        docker exec "$old" php artisan journal:hand-over >/dev/null 2>&1 || :
    fi
    note_wait "$(print_text update.waits_old_app)"
    remove_container "$old" || return 1
    if [ -f "$work/held" ]; then
        docker exec "$candidate" php artisan up || return 1
        rm -f "$work/held"
        move_development_workers || return 1
    fi
    point_front_door app "$target/.docker/web" || return 1
    cp -Rp "$target/.docker/web/." "$releases/.web/" || return 1
    write_development_checkout "$target" "$releases" || return 1
    printf '%s\n' "$commit" > "$updates/development-current.new" || return 1
    mv -f "$updates/development-current.new" "$updates/development-current" || return 1
    touch "$work/switched"
}

# Starts the workers of the new release beside the old ones and has the old ones take no new job, once in an update.
move_development_workers() {
    [ ! -f "$work/moved" ] || return 0
    start_workers_beside "$work" "$WORKERS_BESIDE" candidate_compose "$target" || return 1
    tell_old_workers "$work" "$updates/retired-turns" || return 1
    touch "$work/moved"
}

# Removes the old workers once their jobs ended and moves the rest, after pages and tools use the new checkout.
start_development_workers() {
    # The list of the old workers goes once they are removed, so a later attempt leaves the new ones alone.
    [ ! -f "$work/old-workers" ] ||
        finish_old_workers "$work" "$WORKERS_BESIDE" candidate_compose "$target" || return 1
    replace_workers "scheduler signal-listener updater" candidate_compose "$target" || return 1
    if ! git diff --quiet "$installed" "$commit" -- composer.lock config/reverb.php routes/channels.php; then
        candidate_compose "$target" up -d --no-deps reverb || return 1
    fi
    start_added_services "$target" "$installed" || return 1
    remove_gone_services "$(previous_services "$target" "$installed" || :)" \
        "$(development_compose "$target" config --services || :)" previous_compose "$target" "$installed" || return 1
    # The journal needs the Docker of agents also when it was never started or was stopped; a running one is left.
    candidate_compose "$target" up -d --no-deps --no-recreate --no-build agent-docker || :
    # The new server answers already, so an image that does not build leaves the update standing.
    renew_built_services "$target" "$source" || :
    connect_development_services "$target" || print_text update.services_not_started >&2
}

# Gives the running containers what the release's definitions ask for and they lack, such as a network of the front door.
connect_development_services() (
    tools=$(provide_jq "$PWD/.update")
    PATH=${tools:+$tools:}$PATH
    connect_running_services "$1" candidate_compose "$1"
)

# Removes each retired turn dispatcher once its turns ended. A release an earlier script made leaves a request instead,
# whose dispatcher is made anew once it drained.
apply_development_turns() (
    local updates=$2 request=$2/development-turns retired=$2/retired-turns container current desired
    cd "$1" || return 0
    if [ -s "$retired" ]; then
        remove_drained_turns "$retired"
        [ -s "$retired" ] || clean_retired_checkouts "$updates"
        return 0
    fi
    [ -s "$request" ] || return 0
    read -r desired < "$request" || return 0
    read -r current < "$updates/development-current" || return 0
    [ "$desired" = "$current" ] || return 0
    docker compose exec -T turns test -f /tmp/journal-turns-drained >/dev/null 2>&1 || return 0
    container=$(docker compose ps -q turns) || return 0
    # It holds itself open and ignores a request to stop, and no turn runs in it.
    docker rm -f --volumes "$container" >/dev/null 2>&1 || return 0
    current=$(read_setting JOURNAL_SOURCE_FOLDER)
    candidate_compose "$current" up -d --no-deps turns >> "$updates/last.log" 2>&1 || return 0
    rm -f "$request"
    clean_retired_checkouts "$updates"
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

# Goes back to the old app, without undoing database writes: reject_development_release <step> [reason]
reject_development_release() {
    local app apps
    if [ -f "$work/pinned" ]; then
        apps=$(docker compose ps -a -q app) || return 1
        for app in $apps; do
            [ "$app" = "$old" ] || remove_container "$app" || return 1
        done
        point_front_door app || return 1
    fi
    if [ -f "$work/held" ]; then
        docker exec "$old" php artisan up || return 1
    fi
    write_viewer_build "$source"
    write_status "$updates" "$installed" "$commit" no failed "$1" "$started" "$commit" "$(date +%s)" \
        "${2:+reason=$2}"
    report_development_release "$old"
    rm -f "$request"
    rm -rf "$work"
}

# Updates the screen at each step and keeps its status current while that step works.
release_step() {
    local step=$1 report=$old
    shift
    # The new app reads the database only once it is migrated.
    [ ! -s "$work/commit" ] || report=$(cat "$work/candidate")
    write_status "$updates" "$installed" "$commit" yes running "$step" "$started" "$commit"
    report_development_release "$report"
    WAIT_NOTE=$work/waits-for
    : > "$WAIT_NOTE"
    "$@" >> "$updates/last.log" 2>&1 &
    wait_telling "$!" "$step"
}

# Keeps the status of the step current and prints at least every half minute what it waits for, until its command exits:
#   wait_telling <process> <step>
wait_telling() {
    local process=$1 step=$2 since told now what
    since=$(date +%s)
    told=$since
    while kill -0 "$process" 2> /dev/null; do
        write_status "$updates" "$installed" "$commit" yes running "$step" "$started" "$commit"
        now=$(date +%s)
        if [ $((now - told)) -ge "${UPDATER_TELL_SECONDS:-25}" ]; then
            what=$(cat "$work/waits-for" 2> /dev/null) || what=
            print_text update.still_waiting seconds "$((now - since))" what "${what:-$step}" >> "$updates/last.log"
            told=$now
        fi
        sleep "${UPDATER_BEAT_SECONDS:-5}"
    done
    wait "$process"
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
    note_release_time code
    git clone --quiet --local --no-checkout . "$target" || return 1
    git -C "$target" checkout --quiet --detach "$commit" || return 1
    ln -s /app/storage/installation/development/.env "$target/.env" || return 1
    (umask 077; share_development_settings) || return 1

    note_release_time 'copies of packages and page files'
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

    note_release_time packages
    prepare_release_packages "$old" "$target" || return 1
    note_release_time container
    candidate_compose "$target" run --rm --no-deps -T updater \
        sh .docker/dev/prepare-release.sh "$commit" || return 1
    printf '%s\n' "$commit" > "$target/.installed-commit"
)

# Prints into the update's log when a part of the preparation starts, so a slow one can be seen.
note_release_time() {
    printf '%s %s\n' "$(date +%T)" "$1" >&2
}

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
            sh .docker/app/install-packages.sh /dev/stdin --no-interaction --quiet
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
