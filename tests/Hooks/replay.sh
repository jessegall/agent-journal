#!/bin/sh
# Plays a recording as the test before a release, ending with PASSED or FAILED, or changes its numbers:
#   replay.sh <folder for copy> <database container> <recording> <report folder> <name> [<earlier name>]
#   replay.sh --base <recording> <report> [<more reports of that version>]  |  replay.sh --accept <kind> <why>
set -eu

HERE=$(cd "$(dirname "$0")" && pwd)
ROOT=$(cd "$HERE/../.." && pwd)

main() {
    case ${1:-} in
        --base) shift; write_base "$@" ;;
        --accept) judge accept tests/Hooks/replay-base.json storage/logs/replay-last.json "$2" "$3" ;;
        *) play "$@" ;;
    esac
}

# The agents in containers are started for real, and each query keeps the code that asked, which names what spiked.
play() {
    STARTS=${STARTS:-yes} ASKED_TABLES=${ASKED_TABLES:-all} sh "$HERE/play-minute.sh" "$ROOT" "$@"
}

# write_base <recording> <report …>
write_base() {
    local recording report number=0
    recording=$(basename "$1" .json)
    shift
    for report in "$@"; do
        number=$((number + 1))
        cp "$report" "$ROOT/storage/logs/replay-base-$number.json"
    done
    set --
    while [ "$number" -gt 0 ]; do
        set -- "storage/logs/replay-base-$number.json" "$@"
        number=$((number - 1))
    done
    judge base tests/Hooks/replay-base.json "$recording" "$@"
}

judge() {
    docker run --rm --volume "$ROOT:/app" --workdir /app --entrypoint php \
        "${HOOKS_IMAGE:-agent-journal-6-development}" tests/Hooks/judge-replay.php "$@"
}

main "$@"
