#!/bin/sh
# Runs a long-lived PHP command in development and, once PHP files the app runs changed and stayed still for
# QUIET_SECONDS (10), starts the command again. Tests never count as a change.
set -eu

dev_scripts=$(dirname "$0")
. "$dev_scripts/lib/watch-files.sh"

main() {
    local stamp quiet child relations
    stamp=$(mktemp)
    quiet=$(mktemp)
    start_command "$@"
    child=$!
    relations=
    if [ "${WATCH_RELATION_API:-0}" = 1 ]; then
        sh "$dev_scripts/watch-relation-api.sh" &
        relations=$!
    fi
    trap 'stop_command "$child"; if [ -n "$relations" ]; then stop_command "$relations"; fi; rm -f "$stamp" "$quiet"; exit 0' TERM INT

    while true; do
        sleep "${POLL_SECONDS:-2}"

        if ! is_running "$child"; then
            start_command "$@"
            child=$!
        elif has_changes "$stamp"; then
            wait_for_quiet has_changes touch "$quiet"
            touch "$stamp"
            stop_command "$child"
            start_command "$@"
            child=$!
        fi
    done
}

# The command runs in the background as a child of this shell, never of a subshell, so stop_command can wait for it.
start_command() {
    "$@" &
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
