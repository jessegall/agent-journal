#!/bin/sh
# Runs the watcher over the command in the working folder, changes a PHP file once and stops it after the new start.
#   change-a-file.sh <watcher> <command>
set -eu

main() {
    local watcher
    sh "$1" sh "$2" &
    watcher=$!
    wait_for_starts 1
    echo '<?php' > app/Changed.php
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
