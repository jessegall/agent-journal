#!/bin/sh
# Stands in for a driver: it stops the process that shows its output, waits until the display started another, and
# prints once more.
set -u

main() {
    local shown tries=0
    shown=$(cat "$JOURNAL_DISPLAY_FOLDER/reader")
    kill -9 "$shown"
    while [ "$(cat "$JOURNAL_DISPLAY_FOLDER/reader" 2> /dev/null)" = "$shown" ] && [ "$tries" -lt 50 ]; do
        sleep 0.1
        tries=$(( tries + 1 ))
    done
    printf 'shown again\n'
    sleep 0.3
}

main
