#!/bin/sh
# A channel of Claude Code over stdio: it answers the driver's requests and passes on each line the waiter beside the
# driver leaves in the chat folder, so a waiting message reaches the driver as a channel event.
# Usage: journal-channel.sh <chat folder>
set -u

main() {
    local folder=$1
    pass_lines "$folder" "$$" &
    handle_requests "$folder"
}

# Answers each request; the channel opens once the driver says it is initialized.
handle_requests() {
    local line method id
    while IFS= read -r line; do
        method=$(printf '%s' "$line" | HOME=/dev/null jq -r '.method // ""')
        id=$(printf '%s' "$line" | HOME=/dev/null jq -c '.id // null')
        case "$method" in
            initialize) send_initialize_result "$id" ;;
            notifications/initialized) touch "$1/channel-open" ;;
            ping) send_ping_result "$id" ;;
            tools/list) send_empty_tools "$id" ;;
            *) [ "$id" = null ] || refuse "$id" ;;
        esac
    done
    rm -f "$1/channel-open"
}

send_initialize_result() {
    HOME=/dev/null jq -c --argjson id "$1" '{jsonrpc: "2.0", id: $id, result: .}' "$(dirname "$0")/claude-channel.json"
}

send_ping_result() {
    HOME=/dev/null jq -nc --argjson id "$1" '{jsonrpc: "2.0", id: $id, result: {}}'
}

send_empty_tools() {
    HOME=/dev/null jq -nc --argjson id "$1" '{jsonrpc: "2.0", id: $id, result: {tools: []}}'
}

refuse() {
    HOME=/dev/null jq -nc --argjson id "$1" '{jsonrpc: "2.0", id: $id, error: {code: -32601, message: "Method not found"}}'
}

# Each line the waiter leaves goes to the driver as one channel event, while the channel lives.
pass_lines() {
    while kill -0 "$2" 2> /dev/null; do
        if [ -s "$1/channel-line" ]; then
            mv "$1/channel-line" "$1/channel-line.sending"
            HOME=/dev/null jq -Rsc '{jsonrpc: "2.0", method: "notifications/claude/channel", params: {content: .}}' "$1/channel-line.sending"
            rm -f "$1/channel-line.sending"
        fi
        sleep 1
    done
}

main "$@"
