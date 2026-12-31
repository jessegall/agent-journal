#!/bin/sh
# Plays a recording of journal:record-events on a copy of its journal; the report names classes and tables alone.
#   play-events.sh <dump of the database> <recording.jsonl> <folder for reports> <name> [<earlier name>]
#   play-events.sh compare <earlier report.json> <report.json>
set -eu

# The dump is SQL, plain or packed with gzip, or the custom form of pg_dump; <dump>.shell beside it holds the database of
# the shell. The copy is closed to the internet and only its database, Redis, the hooks program and the player run, so
# no agent starts and no job reaches outside.

HERE=$(cd "$(dirname "$0")" && pwd)
CHECKOUT=$(cd "$HERE/../.." && pwd)
NAME=${JOURNAL_NAME:-journal-events}
export JOURNAL_NAME="$NAME"
COPY=${COPY_FOLDER:-${TMPDIR:-/tmp}/$NAME}/journal-events

main() {
    if [ "$1" = compare ]; then
        compare_reports "$2" "$3"
        return
    fi
    play "$@"
}

play() {
    local dump=$1 recording=$2 reports=$3 name=$4 earlier=${5:-} before=
    mkdir -p "$(dirname "$COPY")" "$reports"
    trap 'sh "$HERE/start-journal.sh" stop "$COPY"' EXIT
    ONLY_DATABASE=yes sh "$HERE/start-journal.sh" "$CHECKOUT" "$COPY" "$dump"
    cp "$HERE"/Event*.php "$HERE/StepLines.php" "$HERE/CountingStatement.php" "$HERE/CountedListener.php" \
        "$HERE/play-events.php" "$COPY/tests/Hooks/"
    cp "$HERE/../Support/Journal/RecordedChains.php" "$COPY/tests/Support/Journal/"
    cp "$recording" "$COPY/storage/events.jsonl"
    [ -z "$earlier" ] || { cp "$reports/$earlier.json" "$COPY/storage/before.json" && before=storage/before.json; }
    run_in_player composer dump-autoload --quiet --no-scripts
    echo "== playing the recording"
    # shellcheck disable=SC2086 # no earlier report is no argument
    run_in_player php -d memory_limit=512M -d display_errors=stderr tests/Hooks/play-events.php play \
        storage/events.jsonl storage/report.json "$(basename "$recording" .jsonl)" $before > "$COPY/storage/report.txt"
    cp "$COPY/storage/report.json" "$reports/$name.json"
    cp "$COPY/storage/report.txt" "$reports/$name.txt"
    cat "$reports/$name.txt"
    [ -z "$earlier" ] || compare_reports "$reports/$earlier.json" "$reports/$name.json"
}

# Holds two reports beside each other in a container that reaches nothing.
compare_reports() {
    local before now
    before=$(cd "$(dirname "$1")" && pwd)/$(basename "$1")
    now=$(cd "$(dirname "$2")" && pwd)/$(basename "$2")
    docker run --rm --network none --volume "$CHECKOUT:/app:ro" --volume "$before:/tmp/before.json:ro" \
        --volume "$now:/tmp/now.json:ro" --workdir /app "${HOOKS_IMAGE:-agent-journal-6-development}" \
        php tests/Hooks/play-events.php compare /tmp/before.json /tmp/now.json
}

# The player has no logs, as a failure may name private texts.
run_in_player() {
    HOOKS_SOURCE=$COPY docker compose --env-file "$COPY/.env" --file "$HERE/compose.yaml" --profile playback \
        run --rm --no-deps -T -e LOG_CHANNEL=null -e LOG_STACK=null player "$@"
}

main "$@"
