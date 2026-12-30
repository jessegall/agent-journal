#!/bin/sh
# Runs the watcher over the command in the working folder, writes a new installed commit, changes a PHP file once the
# watcher had time to see the commit and stops it after the new start.
#   edit-after-an-update.sh <watcher> <command> <starts after the update>
set -eu

main() {
    local watcher
    sh "$1" sh "$2" &
    watcher=$!
    wait_for_starts 1
    # A shell may compare the times of two files by the second alone.
    sleep 1
    echo 'next' > .installed-commit
    sleep 1
    wait_for_starts "$3"
    echo updated >> events
    echo '<?php' > app/Changed.php
    wait_for_starts $(($3 + 1))
    kill -TERM "$watcher"
    wait "$watcher"
}

wait_for_starts() {
    until [ "$(grep -c started events 2> /dev/null)" = "$1" ]; do
        sleep 0.1
    done
}

main "$@"
