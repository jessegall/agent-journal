#!/bin/sh
# Runs a driver that never ends behind the display, takes its terminal away and prints ended once the driver is gone.
# Usage: close-terminal.sh <display> <driver>
set -u

main() {
    local folder driver terminal
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX")
    script -q -c "stty rows 20 columns 80; exec sh '$1' sh '$2' '$folder/pid'" /dev/null > /dev/null 2>&1 < /dev/null &
    terminal=$!
    until [ -s "$folder/pid" ]; do sleep 0.05; done
    driver=$(cat "$folder/pid")
    rm -rf "$folder"
    kill -9 "$terminal"
    while is_running "$driver"; do sleep 0.05; done
    printf 'ended\n'
}

# A process that ended has no command line, also while nothing has collected it yet.
is_running() {
    [ -n "$(tr -d '\0' 2> /dev/null < "/proc/$1/cmdline")" ]
}

main "$@"
