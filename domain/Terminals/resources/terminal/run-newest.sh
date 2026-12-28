#!/bin/sh
# Runs a script of the newest journal client on this machine: run-newest.sh <script> [argument ...]
# The settings of a terminal's driver name this file, so a terminal that already runs takes every later version of the
# hook, the waiter and the status line without a restart. It lies beside the clients, where `current` names the newest.
set -eu

# It runs around every hook, so the shell does all of it itself and starts no program.
main() {
    local script=$1 clients=${0%/*} newest='' origin='' rest folder reader
    shift
    [ ! -f "${JOURNAL_ORIGIN_FILE:-}" ] || read -r origin < "$JOURNAL_ORIGIN_FILE" || :
    # The clients an address sent lie under it, with a dash for each character that is no letter or number.
    folder=$clients/journals/
    rest=$origin
    while [ -n "$rest" ] && [ -d "$clients/journals" ]; do
        case "$rest" in
            [A-Za-z0-9]*) folder=$folder${rest%"${rest#?}"} ;;
            *) folder=$folder- ;;
        esac
        rest=${rest#?}
    done
    ! is_always_taken "$folder" "$origin" || clients=$folder
    [ ! -f "$clients/current" ] || is_sent_without_yes "$clients" "$origin" || read -r newest < "$clients/current" || :
    newest=$clients/$newest
    # Without the newest one the terminal goes on with the client it was started with.
    [ -f "$newest/$script" ] || newest=${JOURNAL_BUNDLE:?}
    # A running driver retains the reader it started with. Move client-owned readers with the hook; leave other paths alone.
    case "${JOURNAL_CONTEXT_USAGE_READER:-}" in
        "${JOURNAL_BUNDLE:-}"/claude-context-usage.jq | "${JOURNAL_BUNDLE:-}"/codex-context-usage.jq)
            reader=$newest/${JOURNAL_CONTEXT_USAGE_READER##*/}
            if [ -f "$reader" ]; then
                JOURNAL_CONTEXT_USAGE_READER=$reader
                export JOURNAL_CONTEXT_USAGE_READER
            fi
            ;;
    esac
    JOURNAL_BUNDLE=$newest
    export JOURNAL_BUNDLE
    exec sh "$newest/$script" "$@"
}

# Whether this terminal takes the clients its own journal sent: only once the user of this machine chose Always for exactly
# its address: is_always_taken <folder> <origin>
is_always_taken() {
    local always=''
    [ -n "$2" ] && [ -f "$1/current" ] && [ -f "$1/always" ] || return 1
    read -r always < "$1/always" || :
    [ "$always" = "$2" ]
}

# Whether the folder holds the clients a journal sent, while this terminal may not take newer ones from it:
# is_sent_without_yes <folder> <origin>
is_sent_without_yes() {
    case "$1" in */journals/*) ! is_always_taken "$1" "$2" ;; *) return 1 ;; esac
}

main "$@"
