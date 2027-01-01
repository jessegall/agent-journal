#!/bin/sh
# Marks a folder trusted in Claude's own settings, so Claude starts there without asking whether to trust it.
set -eu

main() {
    local folder=$1
    local settings="$HOME/.claude.json"
    ensure_settings "$settings"
    trust_folder "$settings" "$folder"
}

# Starts an empty settings file when Claude has none yet.
ensure_settings() {
    [ -f "$1" ] || printf '{}\n' > "$1"
}

# Writes the folder's trust into the settings through a copy, since jq cannot write the file it reads.
trust_folder() {
    local copy
    copy=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX")
    HOME=/dev/null jq --arg folder "$2" \
        '.projects[$folder] += {"hasTrustDialogAccepted": true, "hasCompletedProjectOnboarding": true}' \
        "$1" > "$copy"
    mv "$copy" "$1"
}

main "$@"
