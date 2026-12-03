#!/bin/sh
# Follows a terminal session's Claude Code transcript while its program runs and posts each new piece of text the
# agent writes mid-turn: only what the file grew by is read, at most its last 256 KB, never the whole file.
set -u

# The most a single look reads from the end of what the transcript grew by.
GROWTH_LIMIT=262144

# The transcript lines of Claude Code that hold text the agent wrote.
TEXT_SELECTION='select(.type == "assistant") | .message.content[]? | select(.type == "text") | .text'

main() {
    local config owner offset transcript records
    config=$1
    owner=$2
    offset=0
    records=$(mktemp)
    trap 'rm -f "${records:-}"' EXIT
    # One look always runs, so the transcript's last growth is posted even after the program ended.
    while :; do
        transcript=$(find_transcript "$config")
        if [ -n "$transcript" ]; then
            offset=$(read_growth "$transcript" "$offset" "$records")
            [ ! -s "$records" ] || sh "$(dirname "$0")/post-narration.sh" "$records" "$TEXT_SELECTION" || true
        fi
        kill -0 "$owner" 2> /dev/null || break
        sleep 1
    done
}

# The newest transcript in the session's config folder: the program writes one per conversation.
find_transcript() {
    ls -t "$1"/projects/*/*.jsonl 2> /dev/null | head -n 1
}

# Writes the complete lines the file grew by since the offset into the records file and prints the new offset; a
# line still being written is left for the next look, and a first line cut by the limit is dropped.
read_growth() {
    local size start chunk partial partial_bytes
    size=$(wc -c < "$1" | tr -d ' ')
    : > "$3"
    if [ "$size" -le "$2" ]; then
        printf '%s\n' "$2"
        return 0
    fi
    start=$2
    [ $((size - start)) -le "$GROWTH_LIMIT" ] || start=$((size - GROWTH_LIMIT))
    chunk=$(mktemp)
    tail -c "+$((start + 1))" "$1" | head -c "$((size - start))" > "$chunk"
    partial=$(tail -c 1 "$chunk" | od -An -c | tr -d ' ')
    partial_bytes=0
    [ "$partial" = '\n' ] || partial_bytes=$(tail -n 1 "$chunk" | wc -c | tr -d ' ')
    head -c "$(($(wc -c < "$chunk") - partial_bytes))" "$chunk" | complete_lines "$start" "$2" > "$3"
    rm -f "$chunk"
    printf '%s\n' "$((size - partial_bytes))"
}

# A read that began inside a line, because the limit cut it, drops that first part line.
complete_lines() {
    if [ "$1" -gt "$2" ]; then
        tail -n +2
    else
        cat
    fi
}

main "$@"
