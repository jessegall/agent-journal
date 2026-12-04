#!/bin/sh
# Posts newly completed transcript records while the terminal process lives, reading only a bounded tail.
set -u

GROWTH_LIMIT=262144
LINE_LIMIT=100

main() {
    local config=$1 owner=$2 program=${3:-claude} offset=0 watched= transcript records
    case "$program" in ''|*[!a-z0-9-]*) return 1 ;; esac
    . "$(dirname "$0")/lib/programs/$program-transcript.sh" || return 1
    records=$(mktemp) || return 1
    trap 'rm -f -- "$records"' EXIT
    while :; do
        transcript=$(find_transcript "$config")
        if [ -n "$transcript" ]; then
            if [ "$transcript" != "$watched" ]; then
                watched=$transcript
                offset=0
            fi
            offset=$(read_growth "$transcript" "$offset" "$records")
            [ ! -s "$records" ] || sh "$(dirname "$0")/post-narration.sh" "$records" "$TEXT_SELECTION" || true
        fi
        kill -0 "$owner" 2>/dev/null || break
        sleep 1
    done
}

file_size() {
    stat -c %s "$1" 2>/dev/null || stat -f %z "$1"
}

# The offset advances only after reading an unchanged snapshot, and never past a partial JSON line.
read_growth() (
    local transcript=$1 offset=$2 records=$3 size bytes start chunk last partial=0
    : > "$records"
    size=$(file_size "$transcript") || { printf '%s\n' "$offset"; exit; }
    if [ "$size" -lt "$offset" ]; then offset=0; fi
    if [ "$size" -eq "$offset" ]; then printf '%s\n' "$offset"; exit; fi

    bytes=$((size - offset))
    [ "$bytes" -le "$GROWTH_LIMIT" ] || bytes=$GROWTH_LIMIT
    start=$((size - bytes))
    chunk=$(mktemp) || { printf '%s\n' "$offset"; exit; }
    trap 'rm -f -- "$chunk"' EXIT
    if ! tail -c "$bytes" "$transcript" > "$chunk" || [ "$(file_size "$transcript")" != "$size" ]; then
        printf '%s\n' "$offset"
        exit
    fi
    last=$(tail -c 1 "$chunk" | od -An -c | tr -d ' ')
    [ "$last" = '\n' ] || partial=$(tail -n 1 "$chunk" | wc -c | tr -d ' ')
    head -c "$((bytes - partial))" "$chunk" | complete_lines "$start" "$offset" | tail -n "$LINE_LIMIT" > "$records"
    printf '%s\n' "$((size - partial))"
)

complete_lines() {
    if [ "$1" -gt "$2" ]; then
        tail -n +2
    else
        cat
    fi
}

main "$@"
