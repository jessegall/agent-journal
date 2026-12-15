#!/bin/sh
# A channel of Claude Code over stdio: it answers the program's requests and passes on each line the waiter beside the
# program leaves in the chat folder, so a waiting message reaches the program as a channel event.
# Usage: journal-channel.sh <chat folder>
set -u

main() {
    local folder=$1
    pass_lines "$folder" "$$" &
    answer_requests "$folder"
}

# Answers each request; the channel opens once the program says it is initialized.
answer_requests() {
    local line method id
    while IFS= read -r line; do
        method=$(printf '%s' "$line" | jq -r '.method // ""')
        id=$(printf '%s' "$line" | jq -c '.id // null')
        case "$method" in
            initialize) answer_initialize "$id" ;;
            notifications/initialized) touch "$1/channel-open" ;;
            ping) answer_ping "$id" ;;
            tools/list) answer_no_tools "$id" ;;
            *) [ "$id" = null ] || refuse "$id" ;;
        esac
    done
    rm -f "$1/channel-open"
}

answer_initialize() {
    jq -c --argjson id "$1" '{jsonrpc: "2.0", id: $id, result: .}' "$(dirname "$0")/claude-channel.json"
}

answer_ping() {
    jq -nc --argjson id "$1" '{jsonrpc: "2.0", id: $id, result: {}}'
}

answer_no_tools() {
    jq -nc --argjson id "$1" '{jsonrpc: "2.0", id: $id, result: {tools: []}}'
}

refuse() {
    jq -nc --argjson id "$1" '{jsonrpc: "2.0", id: $id, error: {code: -32601, message: "Method not found"}}'
}

# Each line the waiter leaves goes to the program as one channel event, while the channel lives.
pass_lines() {
    while kill -0 "$2" 2> /dev/null; do
        if [ -s "$1/channel-line" ]; then
            mv "$1/channel-line" "$1/channel-line.sending"
            jq -Rsc '{jsonrpc: "2.0", method: "notifications/claude/channel", params: {content: .}}' "$1/channel-line.sending"
            rm -f "$1/channel-line.sending"
        fi
        sleep 1
    done
}

main "$@"
