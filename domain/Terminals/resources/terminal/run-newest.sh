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
    newest=$clients/$(cat "$clients/current" 2> /dev/null || :)
    # Without the newest one the terminal goes on with the client it was started with.
    [ -f "$newest/$script" ] || newest=${JOURNAL_BUNDLE:?}
    JOURNAL_BUNDLE=$newest
    export JOURNAL_BUNDLE
    exec sh "$newest/$script" "$@"
}

main "$@"
