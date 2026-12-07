#!/bin/sh
# Runs a long-lived PHP command in development and, once PHP files the app runs changed and stayed still for
# QUIET_SECONDS (10), runs RELOAD_COMMAND if set or else starts the command again. Tests never count as a change.
set -eu

dev_scripts=$(dirname "$0")
. "$dev_scripts/lib/watch-files.sh"

main() {
    local stamp quiet child relations
    stamp=$(mktemp)
    quiet=$(mktemp)
    child=$(start_command "$@")
    relations=
    if [ "${WATCH_RELATION_API:-0}" = 1 ]; then
        sh "$dev_scripts/watch-relation-api.sh" &
        relations=$!
    fi
    trap 'stop_command "$child"; if [ -n "$relations" ]; then stop_command "$relations"; fi; rm -f "$stamp" "$quiet"; exit 0' TERM INT

    while true; do
        sleep "${POLL_SECONDS:-2}"

        if ! is_running "$child"; then
            child=$(start_command "$@")
        elif has_changes "$stamp"; then
            wait_for_quiet has_changes touch "$quiet"
            touch "$stamp"
            child=$(apply_change "$child" "$@")
        fi
    done
}

# The command runs in the background, printing to the container's own output, and its process id is printed.
start_command() {
    "$@" >/proc/1/fd/1 2>/proc/1/fd/2 &
    echo "$!"
}

# A process that can reload its code in place does so; any other is started again. The process id is printed.
apply_change() {
    local child
    child=$1
    shift

    if [ -n "${RELOAD_COMMAND:-}" ]; then
        sh -c "$RELOAD_COMMAND" >/proc/1/fd/1 2>/proc/1/fd/2 || true
        echo "$child"
        return
    fi

    stop_command "$child"
    start_command "$@"
}

has_changes() {
    local changed
    changed=$(find app domain config routes database -newer "$1" -name '*.php' -not -path '*/tests/*' -print -quit 2>/dev/null || true)
    [ -n "$changed" ] || [ composer.lock -nt "$1" ]
}

is_running() {
    kill -0 "$1" 2>/dev/null
}

stop_command() {
    kill -TERM "$1" 2>/dev/null || true
    wait "$1" 2>/dev/null || true
}

main "$@"
