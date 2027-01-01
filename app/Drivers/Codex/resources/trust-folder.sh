#!/bin/sh
# Marks a folder trusted in Codex's own settings, so Codex starts there without asking whether to trust it, and puts the
# settings of the run, when it has some, where Codex reads its profile journal.
#   journal-trust-folder <folder> [settings of the run]
set -eu

main() {
    local folder=$1
    local settings="$HOME/.codex/config.toml"
    local key
    key=$(quote_folder "$folder")
    is_trusted "$settings" "$key" || trust_folder "$settings" "$key"
    [ ! -f "${2:-}" ] || cp "$2" "$HOME/.codex/journal.config.toml"
}

# The folder as a quoted key: a JSON string is a valid TOML basic string.
quote_folder() {
    HOME=/dev/null jq -n --arg folder "$1" '$folder'
}

# Whether the settings already name the folder.
is_trusted() {
    [ -f "$1" ] && grep -qF "[projects.$2]" "$1"
}

# Adds the folder's table to the settings.
trust_folder() {
    printf '\n[projects.%s]\ntrust_level = "trusted"\n' "$2" >> "$1"
}

main "$@"
