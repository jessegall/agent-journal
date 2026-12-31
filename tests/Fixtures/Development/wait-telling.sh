#!/bin/sh
# Runs one step of a development release that waits until the line about what it waits for is in the log.
set -eu

main() {
    local library updates work old installed commit started
    cd "$HOME"
    for library in update-status rolling-release development-release; do
        . "$JOURNAL_TEST_SOURCE/scripts/lib/$library.sh"
    done
    . "$JOURNAL_TEST_SOURCE/resources/terminal/lib/texts.sh"
    updates=$HOME work=$HOME old=app installed=one commit=two started=0
    release_step restart wait_for_the_line
}

wait_for_the_line() {
    local looks=0
    note_wait 'the old queue to finish its job'
    while ! grep -q update.still_waiting "$HOME/last.log" && [ "$looks" -lt 15 ]; do
        sleep 0.1
        looks=$((looks + 1))
    done
    [ "$looks" -lt 15 ]
}

main "$@"
