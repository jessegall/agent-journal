#!/bin/sh
# A Claude hook prints the work to stderr. The Codex launcher reads it from stdout.
set -eu

main() {
    local origin work
    IFS= read -r origin < "$JOURNAL_ORIGIN_FILE" || exit 0
    work=$(printf 'header = "Authorization: Bearer %s"\n' "$JOURNAL_TOKEN" |
        curl -q --config - --silent --fail --max-time 250 --connect-timeout 5 \
            --max-redirs 0 --request POST "$origin/hooks/journal/terminal-wake") || exit 0
    [ -n "$work" ] || exit 0

    if [ "$1" = hook ]; then
        printf '%s\n' "$work" >&2
        exit 2
    fi

    printf '%s\n' "$work"
}

main "$@"
