#!/bin/sh
# Replaces the web app while the front door continues passing requests to a ready container.

FRONT_DOOR_SOCKET=/run/journal-caddy.sock

# Checks whether the candidate can start alongside the installed app on the current database and services; notes in the
# work folder when it has migrations to run beside that app first.
can_roll_release() {
    local old
    docker compose exec -T web test -S "$FRONT_DOOR_SOCKET" >/dev/null 2>&1 || return 1
    old=$(docker compose ps -q app) || return 1
    case $old in ''|*[!0-9a-f]*) return 1 ;; esac
    keeps_held_services "$1" || return 1
    if ! docker compose run --rm --no-deps -T app php artisan migrate:status --pending=1 >/dev/null 2>&1; then
        docker compose run --rm --no-deps -T app php artisan journal:migrations-can-roll >/dev/null 2>&1 || return 1
        touch "$1/migrates-beside" || return 1
    fi
    printf '%s\n' "$old" > "$1/rolling-app"
}

# What a rolling update cannot start a second copy of, one a line with its reason; a test holds every service to this
# list or to a way of rolling.
print_services_that_cannot_roll() {
    cat << 'LIST'
web one container holds the ports: it takes new settings while it runs, and is made anew only for a new Caddy or definition
postgres one program writes the data: a new definition holds requests
redis one program holds the queues: a new definition holds requests
agent-docker it runs the containers of agents: a new definition or new files of it hold requests
connections it holds the lines of the machines, which connect again when it is made anew
signals it shares the network of the front door
reverb a second would not share what is sent: it is made anew, and pages connect again and read what is live anew
credentials it owns one socket file
turns a second would take the turns of the first
signal-listener a second would record a signal twice
scheduler a second would start the same scheduled work
machine-connect it holds a port of its own
network-door it holds ports of its own
LIST
}

# The services a rolling update starts a second copy of, before the old one goes, when they changed.
ROLLED_WHEN_CHANGED='hooks file-edits artifact-viewer tunnel'
# The workers it rolls with each release: those the hooks of agents wait for first, those that end a long job last.
WORKERS_ROLLED_FIRST='background queue'
WORKERS_ROLLED_LAST='signins checks copies images long'

# Whether the services that can only be replaced while requests are held stay as they are.
keeps_held_services() {
    local service
    are_files_alike "$1" .docker/agent/dockerd.sh .docker/agent/subuid .docker/agent/subgid \
        installer/helm/journal/files/lib/agents-network.sh || return 1
    for service in postgres redis agent-docker; do
        is_defined_alike "$1" "$service" || return 1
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

# Whether Compose defines the service as the previous release did. One neither can tell of counts as the same.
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
        hooks|file-edits) ! is_image_alike "$1" hooks ;;
        artifact-viewer|tunnel) ! is_image_alike "$1" "$2" ;;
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

# Brings the other services onto the new release beside the old ones, switches traffic to the healthy app, drains the
# original one and brings the workers onto the same release.
finish_rolling_release() {
    local old next host workers services
    old=$(cat "$1/rolling-app")
    next=$(cat "$1/ready-app")
    host=$(app_hostname "$next") || fail "$(print_text update.app_unhealthy)"
    services=$(docker compose config --services) || fail "$(print_text update.services_not_started)"
    services=" $(echo $services) "
    # A change of extensions keeps the release, so no service or setting of it is another one.
    if [ -d "$1/previous" ]; then
        start_new_services "$1" "$services" || fail "$(print_text update.services_not_started)"
        roll_changed_services "$1" "$services" || fail "$(print_text update.services_not_started)"
        open_front_door "$1" "$host" "$services" || fail "$(print_text update.app_unhealthy)"
    else
        point_front_door "$host" || fail "$(print_text update.app_unhealthy)"
    fi
    remove_container "$old" || fail "$(print_text update.services_not_started)"
    point_front_door app || fail "$(print_text update.services_not_started)"
    workers=$(rolling_workers) || fail "$(print_text update.services_not_started)"
    # Service names from Compose are separate arguments.
    replace_workers "$(echo $workers)" docker compose || fail "$(print_text update.services_not_started)"
    if [ -d "$1/previous" ]; then
        replace_other_services "$1" "$services" || fail "$(print_text update.services_not_started)"
        remove_gone_services "$(compose_of "$1/previous" config --services 2>/dev/null || :)" "$services" \
            compose_of "$1/previous" || fail "$(print_text update.services_not_started)"
    fi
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
    if is_same_front_door . "$1/previous" && is_defined_alike "$1" web; then
        are_files_alike "$1" .docker/web/artifact-view.html ||
            docker compose cp .docker/web/artifact-view.html web:/srv/artifact-view/artifact-view.html || return 1
    else
        docker compose up -d --no-deps --wait --wait-timeout "${JOURNAL_UPDATE_WAIT:-600}" web || return 1
        # The signals share the network of the door that went.
        case $3 in *' signals '*) docker compose up -d --no-deps --force-recreate signals || return 1 ;; esac
    fi
    point_front_door "$2"
}

# Makes anew, without a second copy, what cannot run twice and changed: replace_other_services <work folder> " <services> "
replace_other_services() {
    case $2 in
        *' reverb '*) ! has_changed "$1" reverb || docker compose up -d --no-deps reverb || return 1 ;;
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

# Removes the services the new release no longer has, whose workers would go on with the old code. All are told to stop at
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

# Brings the workers onto the new release: each that may run twice is rolled, the rest are made anew.
#   replace_workers "<services>" <compose command>
replace_workers() {
    local services=" $1 " service alone=
    shift
    # The hooks of agents wait for these two, so they come first.
    roll_services "$services" "$WORKERS_ROLLED_FIRST" "$@" || return 1
    for service in $services; do
        case $service in
            # A second one would start the same scheduled work, record a signal twice or take the turns of the first.
            *) case " $WORKERS_ROLLED_FIRST $WORKERS_ROLLED_LAST " in
                *" $service "*) ;;
                *) alone="$alone $service" ;;
            esac ;;
        esac
    done
    # Service names are separate arguments.
    # shellcheck disable=SC2086
    [ -z "$alone" ] || note_wait "$(print_text update.waits_services services "${alone# }")"
    # shellcheck disable=SC2086
    [ -z "$alone" ] || "$@" up -d --no-deps $alone || return 1
    # An old one of these ends a long job first, so they come last.
    roll_services "$services" "$WORKERS_ROLLED_LAST" "$@"
}

# Rolls those of the named services that are among the given ones: roll_services " <given> " "<named>" <compose command>
roll_services() {
    local given=$1 named=$2 service
    shift 2
    for service in $named; do
        case $given in *" $service "*) roll_service "$service" "$@" || return 1 ;; esac
    done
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
    local service=$1 wanted=$2 old seconds=$4 all container new=
    old=" $(echo $3) "
    shift 4
    "$@" up -d --no-deps --no-recreate --scale "$service=$wanted" "$service" || return 1
    all=$("$@" ps --all --quiet "$service") || return 1
    for container in $all; do
        case $old in *" $container "*) ;; *) new="$new $container" ;; esac
    done
    # Container ids are separate arguments.
    # shellcheck disable=SC2086
    [ -n "$new" ] && wait_until_healthy "$seconds" $new ||
        { print_text update.new_not_healthy service "$service" >&2; return 1; }
}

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
        sleep 1
    done
}

# Gives the names of the workers that follow the application image after its handover.
rolling_workers() {
    local services service
    services=$(docker compose config --services) || return 1
    for service in $services; do
        case $service in
            queue|turns|signal-listener|background|scheduler|images|copies|long|checks|signins|credentials)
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
    docker stop "$1" >/dev/null && docker rm "$1" >/dev/null
}
