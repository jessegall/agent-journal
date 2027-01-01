#!/bin/sh
# Writes each screen of /in with one program of its own, two side by side, ten seconds and a bounded file for each. A
# screen whose program was stopped has no result, and no still screen is drawn after the time for all of them.
set -eu

SECONDS_LIMIT=10
# The largest file one program may write, in blocks of 512 bytes: 6 MB.
BLOCKS_LIMIT=12288
AT_ONCE=2
ALL_SECONDS_LIMIT=100

main() {
    refuse_root
    DEADLINE=$(($(date +%s) + ALL_SECONDS_LIMIT))
    export DEADLINE
    write_each_screen
}

refuse_root() {
    [ "$(id -u)" != 0 ] || { echo 'refused to run as root' >&2; exit 1; }
}

write_each_screen() {
    local number=1
    while [ "$number" -le "$SCREENS" ]; do
        write_screen "$number" &
        [ $((number % AT_ONCE)) -ne 0 ] || wait
        number=$((number + 1))
    done
    wait
}

write_screen() {
    (ulimit -f "$BLOCKS_LIMIT" && timeout "$SECONDS_LIMIT" php "/opt/still/${PROGRAM:-write}.php" "$1") ||
        echo "screen $1 was stopped" >&2
}

main "$@"
