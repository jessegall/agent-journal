#!/bin/sh
# The agent's login shell in Codex's image: runs the line the journal rewrote a command to, so each segment is timed.
#   journal-shell -c <command> [arguments...]   (JOURNAL_TOKEN in the environment)
set -u

main() {
    local command origin line
    [ "${1:-}" = "-c" ] && [ "$#" -ge 2 ] || exec /bin/sh "$@"
    command=$2
    shift 2
    origin=$(read_origin) || exec /bin/sh -c "$command" "$@"
    line=$(fetch_line "$origin" "$command") || line=$command
    exec /bin/sh -c "$line" "$@"
}

# The journal's address comes from a file the image or launcher writes, never from the agent's environment.
read_origin() {
    local file
    file=${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}
    [ -s "$file" ] || return 1
    head -n 1 "$file"
}

# The line the journal kept for the command; the bearer reaches curl on its standard input.
fetch_line() {
    local body
    body=$(jq -cn --arg command "$2" '{command: $command}') || return 1
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" | curl -q --config - --silent --fail \
        --max-time 5 --connect-timeout 2 --max-redirs 0 --header 'Content-Type: application/json' \
        --data-binary "$body" "$1/shell-lines"
}

main "$@"
