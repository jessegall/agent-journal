#!/bin/sh
# Runs a long-lived PHP command in development and starts it again once the journal was updated, which writes
# .installed-commit. With hot reload on it also starts it again once PHP files the app runs changed and stayed still
# for QUIET_SECONDS (10). Tests never count as a change.
set -eu

dev_scripts=$(dirname "$0")
. "$dev_scripts/lib/watch-files.sh"
. "$dev_scripts/../../scripts/lib/settings.sh"

main() {
    local stamp quiet child relations
    stamp=$(mktemp)
    quiet=$(mktemp)
    start_command "$@"
    child=$!
    relations=
    # Nobody edits a model in the checkout the journal runs from, and an update that moves its files looks like an edit.
    if [ "${WATCH_RELATION_API:-0}" = 1 ] && [ -z "${JOURNAL_SOURCE_FOLDER:-}" ]; then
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

# Whether the journal was updated since the stamp, or, with hot reload on, the code it runs changed.
has_changes() {
    [ .installed-commit -nt "$1" ] || { is_hot_reload && has_code_changes "$1"; }
}

has_code_changes() {
    local changed
    changed=$(find app domain config routes database -newer "$1" -name '*.php' -not -path '*/tests/*' -print -quit 2>/dev/null || true)
    [ -n "$changed" ] || [ composer.lock -nt "$1" ]
}

# Whether hot reload is on: as the Developer settings last wrote it, else as JOURNAL_HOT_RELOAD in .env says.
is_hot_reload() {
    local written
    written=$(cat "${JOURNAL_UPDATES_FOLDER:-storage/installation/updates}/hot-reload" 2>/dev/null || true)
    if [ -n "$written" ]; then
        [ "$written" = on ]
        return
    fi
    [ "$(read_setting JOURNAL_HOT_RELOAD 2>/dev/null)" = yes ]
}

is_running() {
    kill -0 "$1" 2>/dev/null
}

stop_command() {
    kill -TERM "$1" 2>/dev/null || true
    wait "$1" 2>/dev/null || true
}

main "$@"
