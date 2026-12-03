#!/bin/sh
# Posts text selected by the driver from the watcher's complete transcript records.
set -eu

main() {
    local records expression excerpts payload origin folder
    records=$1
    expression=$2
    excerpts=$(jq -Rc "fromjson? | ($expression) | strings | select(length > 0) | {text: .[:16384]}" "$records")
    [ -n "$excerpts" ] || return 0
    IFS= read -r origin < "$JOURNAL_ORIGIN_FILE"
    folder=$(mktemp -d)
    trap 'rm -rf "${folder:-}"' EXIT

    while IFS= read -r payload; do
        printf '%s' "$payload" > "$folder/payload"

        printf 'header = "Authorization: Bearer %s"\n' "$JOURNAL_TOKEN" | curl -q --config - \
            --silent --show-error --fail --max-time 5 --connect-timeout 3 --max-redirs 0 \
            --header 'Content-Type: application/json' --data-binary "@$folder/payload" \
            "$origin/hooks/journal/agent-narrated" > /dev/null || return 1
    done <<EOF
$excerpts
EOF
}

main "$@"
