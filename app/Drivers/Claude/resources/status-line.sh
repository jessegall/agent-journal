#!/bin/sh
# Claude's status line: keeps the model, how hard it thinks, how full the session's context is and how much of the subscription is used, as
# Claude reports them, where the hook relay reads them.
set -eu

# The model, the effort, the percent and the window of the context, and each limit of the subscription with the length of its window.
REPORT='{
    model: .model.id,
    effort: .effort.level?,
    percent: .context_window.used_percentage,
    window: .context_window.context_window_size,
    limits: [
        (.rate_limits.five_hour // empty | . + {minutes: 300}),
        (.rate_limits.seven_day // empty | . + {minutes: 10080})
        | select(.resets_at) | {window_minutes: .minutes, used_percent: .used_percentage, resets_at}
    ]
}'

main() {
    local input session folder
    input=$(cat)
    session=$(printf '%s' "$input" | jq -r '.session_id // empty')
    [ -n "$session" ] || return 0
    folder=$(find_context_folder)
    mkdir -p "$folder"
    printf '%s' "$input" | jq -c "$REPORT" > "$folder/$session.json"
}

# The folder the hook relay reads a session's window from.
find_context_folder() {
    printf '%s\n' "${JOURNAL_CONTEXT_FOLDER:-$HOME/.journal-context}"
}

main "$@"
