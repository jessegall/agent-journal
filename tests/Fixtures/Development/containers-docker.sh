#!/bin/sh
# A docker that keeps the containers of one service, each a file in containers holding its state and health. As Compose
# does, a wait fails for any container of the service that does not run well, old or new.
set -eu

main() {
    echo "$*" >> "$HOME/calls"
    case $1 in
        compose) shift && run_compose "$@" ;;
        inspect) shift && print_containers "$@" ;;
        stop) ;;
        rm) shift && remove_container "$@" ;;
        exec) return 1 ;;
        *) return 1 ;;
    esac
}

run_compose() {
    while [ "$1" = -f ] || [ "$1" = --project-directory ]; do
        shift 2
    done
    case "$*" in
        ps*--all*|ps*-a*) list_containers '' ;;
        ps*) list_containers running ;;
        up*--scale*) scale_up "$@" ;;
        up*|exec*|logs*) ;;
        *) return 1 ;;
    esac
}

list_containers() {
    local file state health
    for file in "$HOME"/containers/*; do
        [ -e "$file" ] || continue
        read -r state health < "$file"
        [ -n "$1" ] && [ "$state" = exited ] || echo "${file##*/}"
    done
}

# Removes the container that stands last, after the options.
remove_container() {
    while [ "$#" -gt 1 ]; do shift; done
    rm "$HOME/containers/$1"
}

# Starts what had ended, makes containers until there are as many as asked, then waits when it was asked to.
scale_up() {
    local wanted= is_waiting= file state health count=0
    for argument; do
        case $argument in
            --wait) is_waiting=yes ;;
            *=[0-9]*) wanted=${argument#*=} ;;
        esac
    done
    for file in "$HOME"/containers/*; do
        [ -e "$file" ] || continue
        count=$((count + 1))
    done
    while [ "$count" -lt "$wanted" ]; do
        count=$((count + 1))
        echo "running $NEW_HEALTH" > "$HOME/containers/new-$count"
    done
    [ -n "$is_waiting" ] || return 0
    for file in "$HOME"/containers/*; do
        read -r state health < "$file"
        case "$state $health" in
            'running healthy'|'running none') ;;
            *) echo "container ${file##*/} is unhealthy" >&2 && return 1 ;;
        esac
    done
}

print_containers() {
    local format=$2 container state health
    shift 2
    for container; do
        [ -f "$HOME/containers/$container" ] || return 1
        read -r state health < "$HOME/containers/$container"
        case $format in
            *Health*) echo "$state $health" ;;
            *Status*) echo "$state" ;;
            *) echo "$container" ;;
        esac
    done
}

main "$@"
