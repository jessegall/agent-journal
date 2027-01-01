#!/bin/sh
# Gives each running container the networks and mounts its description asks for, comparing with the container that runs,
# never with the release before. Sourced after rolling-release.sh:
#   . scripts/lib/connected-services.sh

# Connects what is missing while the containers run, and makes anew those that lack a mount, or the front door a page.
# A release that is described elsewhere names its folder and the Compose that reads it:
#   connect_running_services [release folder] [compose command...]
connect_running_services() {
    local release=. containers inspected config plan action service name network address aliases remake= door= status=0
    [ "$#" -eq 0 ] || { release=$1; shift; }
    [ "$#" -gt 0 ] || set -- docker compose
    command -v jq > /dev/null 2>&1 || return 1
    containers=$("$@" ps -q) || return 1
    [ -n "$containers" ] || return 0
    # The container ids are words of their digest.
    # shellcheck disable=SC2086
    inspected=$(docker inspect $containers) || return 1
    config=$("$@" config --format json) || return 1
    plan=$({ printf '%s\n' "$config"; printf '%s\n' "$inspected"; } |
        HOME=/dev/null jq -rs -f "${JOURNAL_SCRIPTS_FOLDER:-scripts}/lib/connected-services.jq") ||
        return 1
    ! has_running_front_door || door_has_release_pages "$release" || door=yes
    while read -r action service name network address aliases; do
        [ "$action" != remake ] || { [ "$service" != web ] || door=yes; }
        case $action:$service in
            :* | remake:web) ;;
            remake:*) remake="$remake $service" ;;
            *) connect_service_network "$action" "$service" "$name" "$network" "$address" "$aliases" "$door" || status=1 ;;
        esac
    done << PLAN
$plan
PLAN
    # An up of the turns would end an old dispatcher with the turns it still runs.
    [ ! -s storage/installation/reports/retired-turns ] || remake=$(printf '%s' "$remake" | sed 's/ turns//')
    # Service names are separate arguments.
    # shellcheck disable=SC2086
    [ -z "$remake" ] || "$@" up -d --no-deps $remake < /dev/null || status=1
    [ -z "$door" ] || make_front_door_complete "$config" "$release" "$@" || status=1
    return "$status"
}

# Joins one container to a network with its aliases: a container already on it is taken off first, as Docker gives an
# alias only when it connects. The front door that is made anew anyway is left alone.
#   connect_service_network <connect|reconnect> <service> <container> <network> <address or -> "<aliases>" <door>
connect_service_network() {
    local action=$1 service=$2 name=$3 network=$4 address=$5 aliases=$6 door=$7 alias
    [ "$service" != web ] || [ -z "$door" ] || return 0
    set --
    for alias in $aliases; do
        set -- "$@" --alias "$alias"
    done
    [ "$address" = - ] || set -- "$@" --ip "$address"
    [ "$action" != reconnect ] || docker network disconnect "$network" "$name" < /dev/null || return 1
    docker network connect "$@" "$network" "$name" < /dev/null
}

# Makes the front door anew once the app behind it serves, and the signals that share its network with it:
#   make_front_door_complete <described services> <release folder> <compose command...>
make_front_door_complete() {
    local config=$1 release=$2
    shift 2
    "$@" up -d --no-deps --force-recreate --timeout 2 --wait --wait-timeout "${JOURNAL_UPDATE_WAIT:-600}" web || return 1
    case $config in
        *'"signals"'*) "$@" up -d --no-deps --force-recreate signals || return 1 ;;
    esac
    point_front_door app "$release/.docker/web"
}
