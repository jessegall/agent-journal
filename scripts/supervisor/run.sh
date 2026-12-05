#!/bin/sh
# Runs only the installed generation named by the private host reservation.
set -eu

main() (
    [ "$#" -eq 1 ] || exit 64
    PATH=/usr/bin:/bin
    export PATH
    umask 077
    base=$(CDPATH= cd -P "$(dirname "$0")" && pwd)
    . "$base/actions.sh"

    read_reservation "$1"
    require_ready_generation
    mkdir "$reservation/writer" || exit 75
    sleeper=
    trap 'release_writer' 0
    trap 'exit 1' HUP INT TERM
    require_ready_generation

    while :; do
        record_progress
        sleep 10 &
        sleeper=$!
        wait "$sleeper"
        sleeper=
        require_ready_generation
    done
)

main "$@"
