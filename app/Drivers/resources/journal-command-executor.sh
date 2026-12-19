#!/bin/sh
# Runs one command of a shell line the journal rewrote; a sender beside it notifies the journal when it started and stopped.
#   journal-command-executor [--detach] <segment id> <program> [arguments...]   (JOURNAL_TOKEN in the environment)
set -u

main() {
    local segment origin ended code
    if [ "$1" = --detach ]; then
        shift
        detach_session "$@"
    fi
    segment=$1
    shift
    origin=$(read_origin) || exec "$@"
    ended=$(mktemp) || exec "$@"
    notify_in_order "$origin" "$segment" "$(now)" "$ended" &
    run_segment "$@"
    code=$?
    printf '%s %s\n' "$code" "$(now)" > "$ended.tmp" && mv "$ended.tmp" "$ended"
    exit "$code"
}

# Starts the wrapper again in a session of its own where the machine has setsid, so a background segment outlives the
# process group of the line; without setsid it runs in the line's group.
detach_session() {
    if command -v setsid > /dev/null 2>&1; then
        exec setsid "$0" "$@"
    fi
}

# The journal's address comes from a file the image or launcher writes, never from the agent's environment.
read_origin() {
    local file
    file=${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}
    [ -s "$file" ] || return 1
    head -n 1 "$file"
}

# Seconds since the epoch, the moment a signal is about.
now() {
    date +%s
}

# Runs the segment as it was written, keeping its exit code.
run_segment() {
    "$@"
}

# Sends the start, waits until the segment wrote its end, then sends the end: in order, and never in the segment's way.
notify_in_order() {
    local origin=$1 segment=$2 started=$3 ended=$4 code at
    notify_journal "$origin" "$segment" "{\"signal\":\"started\",\"at\":$started}"
    while [ ! -s "$ended" ]; do
        sleep 0.1
    done
    read -r code at < "$ended"
    rm -f "$ended"
    notify_journal "$origin" "$segment" "{\"signal\":\"stopped\",\"exitCode\":$code,\"at\":$at}"
}

# A notify_journal that fails never stops the segment; the bearer reaches curl on its standard input.
notify_journal() {
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" | curl -q --config - --silent \
        --max-time 5 --connect-timeout 2 --max-redirs 0 --header 'Content-Type: application/json' \
        --data-binary "$3" --output /dev/null "$1/shell-segments/$2" 2> /dev/null || true
}

main "$@"
