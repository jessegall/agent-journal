#!/bin/sh
# Regenerates relation traits in the development app when a model's source changes.
set -eu

. "$(dirname "$0")/lib/watch-files.sh"

QUIET_SECONDS=${RELATION_QUIET_SECONDS:-1}

list_model_checksums() {
    local folder
    for folder in app/*/Models domain/*/src/Models; do
        [ -d "$folder" ] || continue
        find "$folder" -type f -name '*.php' ! -path '*/Concerns/Api/*' -exec cksum {} +
    done | LC_ALL=C sort
}

record_models() {
    list_model_checksums > "$1"
}

detect_model_changes() {
    [ "$(list_model_checksums)" != "$(cat "$1")" ]
}

main() {
    local stamp pending generated
    stamp=$(mktemp)
    pending=$(mktemp)
    generated=0
    trap 'rm -f "$stamp" "$pending"' EXIT
    trap 'exit 0' TERM INT

    while true; do
        if [ "$generated" = 0 ] || detect_model_changes "$stamp"; then
            wait_for_quiet detect_model_changes record_models "$pending"
            # Without a time limit: cut off on a busy machine, it would start over and keep that machine busy.
            if php -d max_execution_time=0 tools/refactor relation-api --apply; then
                cp "$pending" "$stamp"
                generated=1
            fi
        fi

        sleep "${RELATION_POLL_SECONDS:-1}"
    done
}

main "$@"
