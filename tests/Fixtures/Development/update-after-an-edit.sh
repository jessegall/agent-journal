#!/bin/sh
# Runs the watcher over the command in the working folder, changes a PHP file, notes the edit once the watcher had time
# to see it, then writes a new installed commit and stops the watcher after the new start.
#   update-after-an-edit.sh <watcher> <command>
set -eu

main() {
    local watcher
    sh "$1" sh "$2" &
    watcher=$!
    wait_for_starts 1
    echo '<?php' > app/Changed.php
    sleep 1
    echo edited >> events
    echo 'next' > .installed-commit
    wait_for_starts 2
    kill -TERM "$watcher"
    wait "$watcher"
}

wait_for_starts() {
    until [ "$(grep -c started events 2> /dev/null)" = "$1" ]; do
        sleep 0.1
    done
}

main "$@"
