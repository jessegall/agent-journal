#!/bin/sh
# Claude's status line: keeps how full the session's context is, as Claude reports it against the window the user set,
# where the hook relay reads it.
set -eu

main() {
    local input session folder
    input=$(cat)
    session=$(printf '%s' "$input" | jq -r '.session_id // empty')
    [ -n "$session" ] || return 0
    folder=$(find_context_folder)
    mkdir -p "$folder"
    printf '%s' "$input" | jq -c '{percent: .context_window.used_percentage, window: .context_window.context_window_size}' \
        > "$folder/$session.json"
}

# The folder the hook relay reads a session's window from.
find_context_folder() {
    printf '%s\n' "${JOURNAL_CONTEXT_FOLDER:-$HOME/.journal-context}"
}

main "$@"
