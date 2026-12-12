#!/bin/sh
# Runs one segment of a shell line the journal rewrote, telling the journal when it started and stopped.
#   journal-segment <segment id> <program> [arguments...]   (JOURNAL_TOKEN in the environment)
set -u

main() {
    local segment origin code
    segment=$1
    shift
    origin=$(read_origin) || exec "$@"
    notify_journal "$origin" "$segment" '{"signal":"started"}'
    run_segment "$@"
    code=$?
    notify_journal "$origin" "$segment" "{\"signal\":\"stopped\",\"exitCode\":$code}"
    exit "$code"
}

# The journal's address comes from a file the image or launcher writes, never from the agent's environment.
read_origin() {
    local file
    file=${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}
    [ -s "$file" ] || return 1
    head -n 1 "$file"
}

# Runs the segment as it was written, keeping its exit code.
run_segment() {
    "$@"
}

# A notify_journal that fails never stops the segment; the bearer reaches curl on its standard input.
notify_journal() {
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" | curl -q --config - --silent \
        --max-time 5 --connect-timeout 2 --max-redirs 0 --header 'Content-Type: application/json' \
        --data-binary "$3" --output /dev/null "$1/shell-segments/$2" 2> /dev/null || true
}

main "$@"
