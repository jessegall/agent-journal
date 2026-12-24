#!/bin/sh
# Runs a script of the newest journal client on this machine: run-newest.sh <script> [argument ...]
# The settings of a terminal's driver name this file, so a terminal that already runs takes every later version of the
# hook, the waiter and the status line without a restart. It lies beside the clients, where `current` names the newest.
set -eu

main() {
    local clients newest script
    script=$1
    shift
    clients=$(dirname "$0")
    clients=$(print_journal_clients "$clients") || :
    newest=$clients/$(cat "$clients/current" 2> /dev/null || :)
    # Without the newest one the terminal goes on with the client it was started with.
    [ -f "$newest/$script" ] || newest=${JOURNAL_BUNDLE:?}
    JOURNAL_BUNDLE=$newest
    export JOURNAL_BUNDLE
    exec sh "$newest/$script" "$@"
}

# The folder of the clients this terminal takes: those its own journal sent, once the user of this computer chose Always
# for exactly its address, or else the given ones.
print_journal_clients() {
    local origin folder
    origin=$(head -n 1 "${JOURNAL_ORIGIN_FILE:-}" 2> /dev/null || :)
    folder=$1/journals/$(printf '%s' "$origin" | tr -c 'A-Za-z0-9' '-')
    if [ -n "$origin" ] && [ -f "$folder/current" ] && [ "$(cat "$folder/always" 2> /dev/null)" = "$origin" ]; then
        printf '%s\n' "$folder"
    else
        printf '%s\n' "$1"
    fi
}

main "$@"
