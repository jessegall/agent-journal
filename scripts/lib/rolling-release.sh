#!/bin/sh
# Replaces the web app while the front door continues passing requests to a ready container.

FRONT_DOOR_SOCKET=/run/journal-caddy.sock

# Checks whether the candidate can start alongside the installed app on the current database and services; notes in the
# work folder when it has migrations to run beside that app first.
can_roll_release() {
    local old migration
    docker compose exec -T web test -S "$FRONT_DOOR_SOCKET" >/dev/null 2>&1 ||
        { print_text update.held_front_door; return 1; }
    old=$(docker compose ps -q app) || old=
    case $old in ''|*[!0-9a-f]*) print_text update.held_app; return 1 ;; esac
    keeps_held_services "$1" || return 1
    if ! docker compose run --rm --no-deps -T app php artisan migrate:status --pending=1 >/dev/null 2>&1; then
        migration=$(docker compose run --rm --no-deps -T app php artisan journal:migrations-can-roll 2>/dev/null) ||
            { print_text update.held_migration migration "$migration"; return 1; }
        touch "$1/migrates-beside" || return 1
    fi
    printf '%s\n' "$old" > "$1/rolling-app"
}

# What a rolling update cannot start a second copy of, one a line with its reason; a test holds every service to this
# list or to a way of rolling.
print_services_never_rolled() {
    cat << 'LIST'
web one container holds the ports: it takes new settings while it runs, and is made anew only when its Caddy or definition is new
postgres one program writes the data: a new definition holds requests
redis one program holds the queues: a new definition holds requests
agent-docker it runs the containers of agents: a new definition or new files of it hold requests
message-center two would write the files of the same answers: it is made anew, and goes on from what is on disk
connections it holds the lines of the machines, which connect again when it is made anew
signals it shares the network of the front door
reverb a second would not share what is sent: it is made anew, and pages connect again and load what is live anew
credentials it owns one socket file
engine a second would take the right to publish from the first
signal-listener a second would record a signal twice
scheduler a second would start the same scheduled work
machine-connect it holds a port of its own
network-door it holds ports of its own
demos it holds a port of its own: it is made anew when it changed, and the page of a demo loads again
LIST
}

# The services a rolling update starts a second copy of, before the old one goes, when they changed.
ROLLED_WHEN_CHANGED='hooks file-edits artifact-viewer guest-chat tunnel'
# The workers a second copy of runs beside the old one during an update: each takes its work from a queue that gives a
# job to one of them alone.
WORKERS_BESIDE='background queue turns signins checks copies images long'

# Whether the services that can only be replaced while requests are held stay as they are; says which one does not.
keeps_held_services() {
    local file service
    for file in .docker/agent/dockerd.sh .docker/agent/subuid .docker/agent/subgid \
        installer/helm/journal/files/lib/agents-network.sh; do
        are_files_alike "$1" "$file" || { print_text update.held_file file "$file"; return 1; }
    done
    for service in postgres redis agent-docker; do
        is_defined_alike "$1" "$service" || { print_text update.held_service service "$service"; return 1; }
    done
}

# Whether these files hold what they held in the previous release: are_files_alike <work folder> <file...>
are_files_alike() {
    local work=$1
    shift
    [ "$(mark_files "$work/previous" "$@")" = "$(mark_files . "$@")" ]
}

# Runs Compose on the definitions a release folder holds, with this project's settings: compose_of <folder> <command...>
compose_of() {
    local folder=$1 rest file words
    shift
    words=$#
    rest=$(read_setting COMPOSE_FILE)
    # The names of the files are separated by colons; a file the folder does not hold is the installation's own.
    rest=${rest:-compose.yaml}:
    while [ -n "$rest" ]; do
        file=${rest%%:*}
        rest=${rest#*:}
        [ ! -f "$folder/$file" ] || file=$folder/$file
        set -- "$@" -f "$file"
    done
    # The files stand before the command, so the words of the command move behind them.
    while [ "$words" -gt 0 ]; do
        set -- "$@" "$1"
        shift
        words=$((words - 1))
    done
    docker compose --project-directory . "$@"
}

# Whether Compose defines the service as the previous release did. One neither lists counts as the same.
is_defined_alike() {
    local old new
    old=$(compose_of "$1/previous" config --hash "$2" 2>/dev/null) || old=
    new=$(compose_of . config --hash "$2" 2>/dev/null) || new=
    [ "$old" = "$new" ]
}

# Whether the build left the image of a service as it was; a service the build does not make keeps it.
is_image_alike() {
    local service image images
    while read -r service image; do
        [ "$service" = "$2" ] || continue
        images=$(docker image inspect --format '{{.Id}}' "$image:previous" "$image" 2>/dev/null) || return 1
        set -- $images
        [ "$#" -eq 2 ] && [ "$1" = "$2" ]
        return
    done < "$1/images"
}

# Whether a service runs on something else in the new release: its definition, its image or the files it reads at its start.
has_changed() {
    is_defined_alike "$1" "$2" || return 0
    case $2 in
        hooks|file-edits|demos) ! is_image_alike "$1" hooks ;;
        artifact-viewer|tunnel) ! is_image_alike "$1" "$2" ;;
        guest-chat) ! is_image_alike "$1" artifact-viewer ;;
        reverb) ! are_files_alike "$1" composer.lock config/reverb.php routes/channels.php ;;
        *) return 1 ;;
    esac
}

# Pins traffic to the installed app until Compose reports the new replica healthy.
start_rolling_release() {
    local work=$1 old host apps next seconds=${JOURNAL_UPDATE_WAIT:-600}
    old=$(cat "$work/rolling-app")
    host=$(app_hostname "$old") || abort_update "$work" "$(print_text update.app_unhealthy)"
    point_front_door "$host" "$work/previous/.docker/web" ||
        abort_update "$work" "$(print_text update.app_unhealthy)"
    if ! start_new_app "$seconds" "$old" && ! retry_new_app "$seconds" "$old"; then
        abort_update "$work" "$(print_text update.app_unhealthy)"
    fi
    apps=$(docker compose ps -q app) || abort_update "$work" "$(print_text update.app_unhealthy)"
    next=$(other_app "$old" "$apps") || abort_update "$work" "$(print_text update.app_unhealthy)"
    print_text update.app_ready
    printf '%s\n' "$next" > "$work/ready-app"
    write_installed_commit "$2" || abort_update "$work" "$(print_text update.services_not_started)"
    finish_rolling_release "$work"
}

# Brings the other services and the workers onto the new release beside the old ones, switches traffic to the healthy app,
# drains the original one and removes the old workers.
finish_rolling_release() {
    local old next host workers services
    old=$(cat "$1/rolling-app")
    next=$(cat "$1/ready-app")
    host=$(app_hostname "$next") || fail "$(print_text update.app_unhealthy)"
    services=$(docker compose config --services) || fail "$(print_text update.services_not_started)"
    services=" $(echo $services) "
    workers=$(rolling_workers) || fail "$(print_text update.services_not_started)"
    workers=$(echo $workers)
    # A change of extensions keeps the release, so no service or setting of it is another one.
    if [ -d "$1/previous" ]; then
        start_new_services "$1" "$services" || fail "$(print_text update.services_not_started)"
        roll_changed_services "$1" "$services" || fail "$(print_text update.services_not_started)"
    fi
    start_workers_beside "$1" "$workers" docker compose || fail "$(print_text update.services_not_started)"
    # The old workers are told as the new app takes the requests, so none of them takes what that app queues.
    tell_old_workers "$1" storage/installation/reports/retired-turns ||
        fail "$(print_text update.services_not_started)"
    if [ -d "$1/previous" ]; then
        open_front_door "$1" "$host" "$services" || fail "$(print_text update.app_unhealthy)"
    else
        point_front_door "$host" || fail "$(print_text update.app_unhealthy)"
    fi
    remove_container "$old" || fail "$(print_text update.services_not_started)"
    point_front_door app || fail "$(print_text update.services_not_started)"
    finish_old_workers "$1" "$workers" docker compose || fail "$(print_text update.services_not_started)"
    replace_workers "$workers" docker compose || fail "$(print_text update.services_not_started)"
    if [ -d "$1/previous" ]; then
        replace_other_services "$1" "$services" || fail "$(print_text update.services_not_started)"
        remove_gone_services "$(compose_of "$1/previous" config --services 2>/dev/null || :)" "$services" \
            compose_of "$1/previous" || fail "$(print_text update.services_not_started)"
    fi
    connect_running_services || print_text update.services_not_started >&2
    docker compose up -d --no-deps --no-recreate agent-docker || :
    build_agent_images
    rm -f "$1/rolling-app" "$1/ready-app"
}

# Starts the services the previous release did not have: start_new_services <work folder> " <services> "
start_new_services() {
    local before service added=
    before=$(compose_of "$1/previous" config --services 2>/dev/null) || return 0
    before=" $(echo $before) "
    for service in $2; do
        case $before in *" $service "*) ;; *) added="$added $service" ;; esac
    done
    # Service names are separate arguments.
    # shellcheck disable=SC2086
    [ -z "$added" ] || docker compose up -d --no-deps $added
}

# Rolls each of the other services that changed: roll_changed_services <work folder> " <services> "
roll_changed_services() {
    local service
    for service in $ROLLED_WHEN_CHANGED; do
        case $2 in *" $service "*) ;; *) continue ;; esac
        has_changed "$1" "$service" || continue
        roll_service "$service" docker compose || return 1
    done
}

# Gives the front door the new release's settings while it runs, and makes it anew only when it cannot go on:
#   open_front_door <work folder> <app host> " <services> "
open_front_door() {
    ! is_door_unchanged "$1" || { load_front_door "$1" "$2"; return; }
    # The old door refuses every request from the moment it is told to stop, so it gets two seconds and not ten.
    docker compose up -d --no-deps --timeout 2 --wait --wait-timeout "${JOURNAL_UPDATE_WAIT:-600}" web || return 1
    # The signals share the network of the door that went.
    case $3 in *' signals '*) docker compose up -d --no-deps --force-recreate signals || return 1 ;; esac
    point_front_door "$2"
}

# Whether the front door of the previous release can go on in the new one: is_door_unchanged <work folder>
is_door_unchanged() {
    is_same_front_door . "$1/previous" && is_defined_alike "$1" web && door_has_release_pages && door_has_play_port
}

# Whether the running front door publishes the port of Play that .env names: Compose reads one .env for the old and
# the new definition, so a port added by this update shows in neither.
door_has_play_port() {
    local port
    port=$(read_setting JOURNAL_PLAY_PORT)
    [ -z "$port" ] || [ "$(docker compose port web 54710 2> /dev/null)" = "127.0.0.1:$port" ]
}

# Whether the running front door has every page its Dockerfile puts in its image: one of an older image lacks a new one,
# and takes no copy of it into a folder it does not have. door_has_release_pages [release folder]
door_has_release_pages() {
    local tests
    tests=$(print_page_tests "${1:-.}")
    # The options and paths of test are words of their own.
    # shellcheck disable=SC2086
    [ -z "$tests" ] || docker compose exec -T web test $tests < /dev/null
}

# Prints what test asks of a front door for the pages the Dockerfile of a release copies into its image:
#   print_page_tests <release folder>
print_page_tests() {
    local line target page joined=
    while IFS= read -r line; do
        case $line in 'COPY '*' /srv/'*) ;; *) continue ;; esac
        target=${line##* }
        line=${line#COPY }
        for page in ${line% *}; do
            case $target in */) page=$target${page##*/} ;; *) page=$target ;; esac
            printf '%s-f %s ' "$joined" "$page"
            joined='-a '
        done
    done < "$1/.docker/web/Dockerfile"
}

# Loads the new release's settings and files into the running front door: load_front_door <work folder> <app host>
load_front_door() {
    docker compose cp .docker/web/artifact-view.html web:/srv/artifact-view/artifact-view.html || return 1
    docker compose cp .docker/web/artifact-view-trial.html web:/srv/artifact-view/artifact-view-trial.html || return 1
    docker compose cp .docker/web/guest-chat.html web:/srv/artifact-view/guest-chat.html || return 1
    point_front_door "$2"
}

# Whether a front door runs that takes settings while it runs.
has_running_front_door() {
    docker compose exec -T web test -S "$FRONT_DOOR_SOCKET" >/dev/null 2>&1
}

# Starts every service and removes those the release no longer has, without making a running front door anew. That door
# then keeps its old image, so the next `docker compose up -d` by hand makes it anew once, and the signals with it.
start_behind_front_door() {
    local services service others= beside=
    has_running_front_door || { docker compose up -d --remove-orphans; return; }
    services=$(docker compose config --services) || return 1
    for service in $services; do
        case $service in
            web) ;;
            # These depend on the door, which Compose would make anew along with them.
            signals|machine-connect|network-door) beside="$beside $service" ;;
            *) others="$others $service" ;;
        esac
    done
    # Service names are separate arguments.
    # shellcheck disable=SC2086
    docker compose up -d --remove-orphans $others || return 1
    # shellcheck disable=SC2086
    [ -z "$beside" ] || docker compose up -d --no-deps $beside
}

# Makes anew, without a second copy, what cannot run twice and changed: replace_other_services <work folder> " <services> "
replace_other_services() {
    case $2 in
        *' reverb '*) ! has_changed "$1" reverb || docker compose up -d --no-deps reverb || return 1 ;;
    esac
    case $2 in
        *' demos '*) ! has_changed "$1" demos || docker compose up -d --no-deps demos || return 1 ;;
    esac
    case $2 in
        *' connections '*) docker compose up -d --no-deps connections || return 1 ;;
    esac
    case $2 in
        *' signals '*) recreate_if_changed "$1/previous" signals .docker/signals/start.sh || return 1 ;;
    esac
    case $2 in
        *' machine-connect '*)
            recreate_if_changed "$1/previous" machine-connect .docker/web/ConnectCaddyfile || return 1 ;;
    esac
    case $2 in
        *' network-door '*) recreate_if_changed "$1/previous" network-door .docker/web/NetworkCaddyfile || return 1 ;;
    esac
}

# Removes the services the new release no longer has, whose workers would otherwise go on. All are told to stop at
# once, so none takes a new job while another ends its last one. An unreadable list removes nothing.
#   remove_gone_services "<services before>" "<services now>" <compose command of the release before>
remove_gone_services() {
    local before=$1 now gone= service containers container
    now=" $(echo $2) "
    shift 2
    [ "$now" != "  " ] || return 0
    for service in $before; do
        case $now in *" $service "*) ;; *) gone="$gone $service" ;; esac
    done
    [ -n "$gone" ] || return 0
    # Service names and container ids are separate arguments.
    # shellcheck disable=SC2086
    containers=$("$@" ps -a -q $gone) || return 1
    [ -n "$containers" ] || return 0
    note_wait "$(print_text update.waits_old_worker service "${gone# }")"
    # shellcheck disable=SC2086
    docker stop $containers >/dev/null 2>&1 || :
    for container in $containers; do
        remove_container "$container" || return 1
    done
}

# Notes what an update waits for, in the file WAIT_NOTE names, for the line printed while it waits.
note_wait() {
    [ -z "${WAIT_NOTE:-}" ] || printf '%s\n' "$1" > "$WAIT_NOTE"
}

# Starts a second copy of each worker beside the old one and waits until all are healthy, noting the old containers in
# the work folder: start_workers_beside <work folder> "<services>" <compose command>
start_workers_beside() {
    local work=$1 given=" $2 " service container old count added
    shift 2
    if [ ! -f "$work/old-workers" ]; then
        : > "$work/old-workers.new" || return 1
        for service in $WORKERS_BESIDE; do
            case $given in *" $service "*) ;; *) continue ;; esac
            remove_stopped "$service" "$@" || return 1
            old=$("$@" ps -a -q "$service") || return 1
            for container in $old; do
                echo "$service $container" >> "$work/old-workers.new"
            done
        done
        mv -f "$work/old-workers.new" "$work/old-workers" || return 1
    fi
    : > "$work/new-workers" || return 1
    for service in $WORKERS_BESIDE; do
        old=$(print_old_workers "$work" "$service")
        [ -n "$old" ] || continue
        count=0
        for container in $old; do
            count=$((count + 1))
        done
        note_wait "$(print_text update.waits_new_worker service "$service")"
        added=$(add_beside "$service" $((count * 2)) "$old" "$@") || return 1
        echo "$service $added" >> "$work/new-workers"
    done
    wait_for_new_workers "$work"
}

# Waits until each started worker is healthy: wait_for_new_workers <work folder>
wait_for_new_workers() {
    local service containers
    while read -r service containers; do
        # Container ids are separate arguments.
        # shellcheck disable=SC2086
        wait_until_healthy "${JOURNAL_UPDATE_WAIT:-600}" $containers < /dev/null ||
            { print_text update.new_not_healthy service "$service" >&2; return 1; }
    done < "$1/new-workers"
}

# Prints the containers a service had before the update: print_old_workers <work folder> <service>
print_old_workers() {
    sed -n "s/^$2 //p" "$1/old-workers"
}

# Has each old worker take no new job and end the one it has, without waiting for it. An old turn dispatcher is noted in
# the list, as its turns may go on for hours: tell_old_workers <work folder> <list of retired dispatchers>
tell_old_workers() {
    local service container
    STOPPING=
    while read -r service container; do
        docker inspect --format '{{.Id}}' "$container" > /dev/null 2>&1 < /dev/null || continue
        if [ "$service" = turns ]; then
            retire_turns "$container" "$2" < /dev/null || return 1
        else
            docker stop "$container" > /dev/null 2>&1 < /dev/null &
            STOPPING="$STOPPING $!"
        fi
    done < "$1/old-workers"
}

# Has a turn dispatcher start no turn any more, and stay away once its turns ended: retire_turns <container> <list>
retire_turns() {
    mkdir -p "$(dirname "$2")" && echo "$1" >> "$2" || return 1
    docker update --restart=no "$1" > /dev/null || return 1
    docker kill -s USR1 "$1" > /dev/null 2>&1 || :
}

# Waits for the old workers to end their jobs, removes them and gives each service what the release asks of it:
#   finish_old_workers <work folder> "<services>" <compose command>
finish_old_workers() {
    local work=$1 given=" $2 " service container process
    shift 2
    note_wait "$(print_text update.waits_old_worker service "$(echo $given)")"
    for process in ${STOPPING:-}; do
        wait "$process" || :
    done
    while read -r service container; do
        [ "$service" != turns ] || continue
        docker inspect --format '{{.Id}}' "$container" > /dev/null 2>&1 < /dev/null || continue
        docker rm --volumes "$container" > /dev/null 2>&1 < /dev/null || remove_container "$container" < /dev/null || return 1
    done < "$work/old-workers"
    for service in $WORKERS_BESIDE; do
        case $given in *" $service "*) ;; *) continue ;; esac
        # An up of the turns would end the old dispatcher with the turns it still runs.
        if [ "$service" = turns ] && [ -n "$(print_old_workers "$work" turns)" ]; then
            continue
        fi
        "$@" up -d --no-deps "$service" || return 1
    done
    rm -f "$work/old-workers" "$work/new-workers"
}

# Removes each retired turn dispatcher whose turns have ended: remove_drained_turns <list of retired dispatchers>
remove_drained_turns() {
    local container state left=
    [ -f "$1" ] || return 0
    while read -r container; do
        state=$(docker inspect --format '{{.State.Status}}' "$container" 2> /dev/null < /dev/null) || continue
        if [ "$state" = exited ] ||
            docker exec "$container" test -f /tmp/journal-turns-drained > /dev/null 2>&1 < /dev/null; then
            docker rm -f --volumes "$container" > /dev/null 2>&1 < /dev/null && continue
        fi
        left="$left $container"
    done < "$1"
    if [ -z "$left" ]; then
        rm -f "$1"
    else
        # Container ids are separate words.
        # shellcheck disable=SC2086
        printf '%s\n' $left > "$1"
    fi
}

# Makes anew the workers a second copy of would do the same work twice for: replace_workers "<services>" <compose command>
replace_workers() {
    local services=$1 service alone=
    shift
    for service in $services; do
        case " $WORKERS_BESIDE " in
            *" $service "*) ;;
            *) alone="$alone $service" ;;
        esac
    done
    [ -n "$alone" ] || return 0
    note_wait "$(print_text update.waits_services services "${alone# }")"
    # Service names are separate arguments.
    # shellcheck disable=SC2086
    "$@" up -d --no-deps $alone
}

# Replaces the containers of a service one at a time: a new one is healthy before an old one gets its stop, and the old
# one ends its job first. What state an old one is in never matters, as it goes.
#   roll_service <service> <compose command>
roll_service() {
    local service=$1 old container count=0 seconds=${JOURNAL_UPDATE_WAIT:-600}
    shift
    old=$("$@" ps -a -q "$service") || return 1
    if [ -n "$old" ]; then
        remove_stopped "$service" "$@" || return 1
        old=$("$@" ps -a -q "$service") || return 1
        for container in $old; do
            count=$((count + 1))
        done
        for container in ${old:-none}; do
            note_wait "$(print_text update.waits_new_worker service "$service")"
            start_beside "$service" $((count + 1)) "$old" "$seconds" "$@" || return 1
            [ "$container" != none ] || continue
            note_wait "$(print_text update.waits_old_worker service "$service")"
            remove_container "$container" || return 1
        done
    fi
    # Starts one that did not run, and as many as the new release asks for.
    "$@" up -d --no-deps "$service"
}

# Starts one new app beside those given and waits until it is healthy: start_new_app <seconds> "<old containers>"
start_new_app() {
    local seconds=$1 old=$2 container count=0
    remove_stopped app docker compose || return 1
    for container in $old; do
        count=$((count + 1))
    done
    start_beside app $((count + 1)) "$old" "$seconds" docker compose
}

# PHP crashes at some starts and not at the next, so an app that failed is started once more. What it printed goes into the
# update's log first, as its container goes when the update is given up.
retry_new_app() {
    docker compose logs --no-color --tail 100 app 2>&1 || :
    start_new_app "$1" "$2"
}

# Removes each app container that is not among the old ones, which go on serving: remove_new_apps "<old containers>"
remove_new_apps() {
    local old container
    old=" $(echo $1) "
    for container in $(docker compose ps --all --quiet app); do
        case $old in *" $container "*) ;; *) remove_container "$container" || : ;; esac
    done
}

# Removes the containers of a service that have ended, as Compose would start one of them again in place of making a new
# one: remove_stopped <service> <compose command>
remove_stopped() {
    local service=$1 container state
    shift
    for container in $("$@" ps -a -q "$service" 2>/dev/null); do
        state=$(docker inspect --format '{{.State.Status}}' "$container" 2>/dev/null) || continue
        case $state in
            exited|dead|created) remove_container "$container" || return 1 ;;
        esac
    done
}

# Gives a service more containers and waits until each one that is not among the old ones is healthy:
#   start_beside <service> <containers wanted> "<old containers>" <seconds> <compose command>
start_beside() {
    local service=$1 wanted=$2 old=$3 seconds=$4 new
    shift 4
    new=$(add_beside "$service" "$wanted" "$old" "$@") || return 1
    # Container ids are separate arguments.
    # shellcheck disable=SC2086
    wait_until_healthy "$seconds" $new ||
        { print_text update.new_not_healthy service "$service" >&2; return 1; }
}

# Gives a service more containers beside those it has and prints the new ones; fails when there is none:
#   add_beside <service> <containers wanted> "<old containers>" <compose command>
add_beside() {
    local service=$1 wanted=$2 old all container new=
    old=" $(echo $3) "
    shift 3
    "$@" up -d --no-deps --no-recreate --scale "$service=$wanted" "$service" >&2 || return 1
    all=$("$@" ps --all --quiet "$service") || return 1
    for container in $all; do
        case $old in *" $container "*) ;; *) new="$new $container" ;; esac
    done
    [ -n "$new" ] || return 1
    printf '%s\n' "${new# }"
}

# How many seconds pass between two looks at the health of new containers.
HEALTH_LOOK_SECONDS=3

# Waits until each container is healthy, or runs when it has no health check, and fails for one that is unhealthy or has
# ended: wait_until_healthy <seconds> <container...>
wait_until_healthy() {
    local seconds=$1 started states state health is_waiting format
    shift
    format='{{.State.Status}} {{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}'
    started=$(date +%s)
    while :; do
        states=$(docker inspect --format "$format" "$@") || return 1
        is_waiting=
        while read -r state health; do
            case "$state $health" in
                'running healthy'|'running none') ;;
                *' unhealthy'|'exited '*|'dead '*) return 1 ;;
                *) is_waiting=yes ;;
            esac
        done << STATES
$states
STATES
        [ -n "$is_waiting" ] || return 0
        [ $(($(date +%s) - started)) -lt "$seconds" ] || return 1
        sleep "$HEALTH_LOOK_SECONDS"
    done
}

# Gives the names of the workers that follow the application image after its handover.
rolling_workers() {
    local services service
    services=$(docker compose config --services) || return 1
    for service in $services; do
        case $service in
            queue|turns|engine|signal-listener|background|scheduler|images|copies|long|checks|signins|credentials)
                printf '%s\n' "$service" ;;
        esac
    done
}

# Removes a failed candidate before restoring the usual app address.
abandon_rolling_release() {
    local old apps app
    old=$(cat "$1/rolling-app")
    apps=$(docker compose ps -a -q app) || return 1
    for app in $apps; do
        [ "$app" = "$old" ] || remove_container "$app" || return 1
    done
    point_front_door app "$1/previous/.docker/web" || return 1
    rm -f "$1/rolling-app" "$1/ready-app"
}

# Gives the running app container besides the original one when exactly one joined it.
other_app() {
    local old=$1 apps=$2 app next=
    for app in $apps; do
        [ "$app" != "$old" ] || continue
        [ -z "$next" ] || return 1
        next=$app
    done
    [ -n "$next" ] || return 1
    printf '%s\n' "$next"
}

# Gives a container's DNS name on the front door's network.
app_hostname() {
    docker inspect --format '{{slice .Name 1}}' "$1"
}

# Loads settings into the running front door with the app they pass to, without replacing its listeners:
#   point_front_door <app host> [folder of the settings]
point_front_door() {
    local folder=${2:-.docker/web}
    [ -f "$folder/Caddyfile" ] || folder=.docker/web
    print_door_settings "$folder" |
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

# Whether the running front door can go on in the new checkout: the same base image, and the same journal.definition label
# in its Dockerfile. Its settings are loaded while it runs. Raise the label when a page needs the new definition of web.
is_same_front_door() {
    local new old
    [ -n "$2" ] || return 1
    new=$(print_front_door "$1") && old=$(print_front_door "$2") && [ "$new" = "$old" ]
}

# Prints what a front door has to be made anew for.
print_front_door() { grep '^FROM \|^LABEL journal.definition=' "$1/.docker/web/Dockerfile"; }

# Stops a container within its grace period before removing it.
remove_container() {
    docker inspect --format '{{.Id}}' "$1" >/dev/null 2>&1 || return 0
    docker stop "$1" >/dev/null && docker rm --volumes "$1" >/dev/null
}
