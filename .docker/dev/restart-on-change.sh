#!/bin/sh
# Runs a long-lived PHP command in development and starts it again once the journal was updated, which writes
# .installed-commit. With hot reload on it also starts it again once PHP files the app runs changed and stayed still
# for QUIET_SECONDS (10). Tests never count as a change. The web server of a checkout of its own, which
# JOURNAL_SOURCE_FOLDER names, never starts again for an update, as a release brings a server of its own. On USR1 it
# passes that on to the command, which ends once its work has, and then ends itself.
set -eu

dev_scripts=$(dirname "$0")
. "$dev_scripts/lib/watch-files.sh"
. "$dev_scripts/../../scripts/lib/settings.sh"

main() {
    local stamp quiet child pause retiring=
    pause=${POLL_SECONDS:-$(pause_for "$@")}
    hot_reload_at_start=$(read_setting JOURNAL_HOT_RELOAD 2>/dev/null || true)
    watch_updates=yes
    case "$*" in
        *serve.sh*) [ -z "${JOURNAL_SOURCE_FOLDER:-}" ] || watch_updates=no ;;
    esac
    stamp=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX")
    quiet=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX")
    start_command "$@"
    child=$!
    trap 'stop_command "$child"; rm -f "$stamp" "$quiet"; exit 0' TERM INT
    trap 'retiring=yes; kill -USR1 "$child" 2>/dev/null || :' USR1

    while true; do
        # A shell runs a trap only between programs, unless it waits for one.
        sleep "$pause" &
        wait $! || :

        if [ -n "$retiring" ]; then
            is_running "$child" || exit 0
        elif ! is_running "$child"; then
            start_command "$@"
            child=$!
        elif has_changes "$stamp"; then
            was_updated "$stamp" || wait_for_quiet has_changes touch "$quiet"
            touch "$stamp"
            stop_command "$child"
            start_command "$@"
            child=$!
        fi
    done
}

# How long to wait between two looks, which start no other program. An update waits for the web server alone.
pause_for() {
    case "$*" in
        *serve.sh*) echo 0.5 ;;
        *) echo 2 ;;
    esac
}

# The command runs in the background as a child of this shell, never of a subshell, so stop_command can wait for it.
start_command() {
    "$@" &
}

# Whether the journal was updated since the stamp, or, with hot reload on, the code it runs changed.
has_changes() {
    was_updated "$1" || { is_hot_reload && has_code_changes "$1"; }
}

# Whether an update was written as installed since the stamp: its files are all there by then.
was_updated() {
    [ "$watch_updates" = yes ] && [ .installed-commit -nt "$1" ]
}

has_code_changes() {
    local changed
    changed=$(find app domain config routes database -newer "$1" -name '*.php' -not -path '*/tests/*' -print -quit 2>/dev/null || true)
    [ -n "$changed" ] || [ composer.lock -nt "$1" ]
}

# Whether hot reload is on: as the Developer settings last wrote it, else as JOURNAL_HOT_RELOAD in .env was at the start.
is_hot_reload() {
    local switch written
    switch=storage/installation/requests/hot-reload
    written=
    [ -L "$switch" ] || [ ! -r "$switch" ] || read -r written < "$switch" || :
    if [ "$written" = on ] || [ "$written" = off ]; then
        [ "$written" = on ]
        return
    fi
    [ "$hot_reload_at_start" = yes ]
}

is_running() {
    kill -0 "$1" 2>/dev/null
}

stop_command() {
    kill -TERM "$1" 2>/dev/null || true
    wait "$1" 2>/dev/null || true
}

main "$@"
