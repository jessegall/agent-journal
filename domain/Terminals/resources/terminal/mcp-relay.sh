#!/bin/sh
# Relays a driver's line-delimited JSON-RPC requests through the machine's pinned journal connection.
set -eu

JOURNAL_BUNDLE=$(dirname "$0")
. "$JOURNAL_BUNDLE/lib/signed-request.sh"
. "$JOURNAL_BUNDLE/lib/texts.sh"

send_request() {
    local request=$1 origin=$2 answer
    printf '%s\n' "$request" > "$work/request"
    answer=$(send_signed "$JOURNAL_TOKEN" --show-error --max-time 120 \
        --header 'Accept: application/json, text/event-stream' --header 'Content-Type: application/json' \
        --data-binary "@$work/request" --output "$work/reply" --write-out '%{content_type}' "$origin/agent/mcp/v1") || answer=''
    case "$answer" in
        application/json*)
            if [ -s "$work/reply" ] && HOME=/dev/null jq -ec 'select(.jsonrpc == "2.0")' "$work/reply"; then
                return 0
            fi ;;
        text/event-stream*)
            HOME=/dev/null jq -Rc 'select(startswith("data: ")) | ltrimstr("data: ") | fromjson | select(.jsonrpc == "2.0")' "$work/reply"
            return 0 ;;
    esac
    printf '%s\n' "$request" | HOME=/dev/null jq -c --arg message "$(print_text tools.journal_unreached)" \
        'select(has("id")) | {jsonrpc: "2.0", id, error: {code: -32000, message: $message}}'
}

main() {
    local origin request
    [ -n "${JOURNAL_TOKEN:-}" ] && [ -n "${JOURNAL_TLS_PIN:-}" ] || return 1
    origin=$(read_origin)
    umask 077
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal-mcp.XXXXXX")
    trap 'rm -rf -- "$work"' 0
    trap 'exit 1' INT TERM HUP

    while IFS= read -r request; do
        send_request "$request" "$origin"
    done
}

main "$@"
