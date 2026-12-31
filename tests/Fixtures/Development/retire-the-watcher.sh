#!/bin/sh
# Tells the watcher to retire once its command started, and ends as the watcher does: retire-the-watcher.sh <watcher>
set -eu

main() {
    local watcher
    sh "$1" sh command.sh &
    watcher=$!
    while [ ! -f events ]; do
        sleep 0.1
    done
    kill -USR1 "$watcher"
    wait "$watcher"
}

main "$@"
