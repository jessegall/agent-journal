#!/bin/sh
# Runs only the installed generation named by the private host reservation.
set -eu

main() {
    [ "$#" -eq 1 ] || exit 64
    PATH=/usr/bin:/bin
    export PATH
    umask 077
    CDPATH=
    base=$(cd -P "$(dirname "$0")" && pwd)
    . "$base/lib/actions.sh"
    writer=$1/writer
    open_reservation "$1" run_supervisor
}

run_supervisor() {
    local sleeper=
    require_ready_generation
    mkdir "$writer" || exit 75
    trap 'release_writer' 0
    trap 'exit 1' HUP INT TERM
    require_ready_generation

    while :; do
        if [ -e "$state/runtime-ready" ] || [ -L "$state/runtime-ready" ]; then
            require_private_script "$base/lib/runtime.sh"
            . "$base/lib/runtime.sh"
            run_runtime
        else
            record_progress
        fi
        sleep 10 &
        sleeper=$!
        wait "$sleeper"
        sleeper=
        require_ready_generation
    done
}

main "$@"
