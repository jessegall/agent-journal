#!/bin/sh
# Claude's status line: keeps the model, how hard it thinks, how full the session's context is and how much of the subscription is used, as
# Claude reports them, where the hook relay reads them.
set -eu

# The model, the effort, how full the context is, at how many tokens it is, what the user chose for that, and each limit of the
# subscription. Claude names only the window of the model, so the size at which it compacts is read where the user set it: the
# choice is 0 when Claude finds it itself, and nothing when the journal gave this Claude a size no choice replaces.
REPORT='(.model.id // "" | sub("\\[.*$"; "")) as $model
| ($settings | fromjson? // {}) as $chosen
| ([$own | tonumber? // null, $chosen.modelSettings[$model].autoCompactWindow?, $chosen.autoCompactWindow?]
    | map(select(. != null)) | first | numbers // null) as $size
| {
    model: .model.id,
    effort: .effort.level?,
    percent: .context_window.used_percentage,
    window: (if $size == null then null else [$size, .context_window.context_window_size // $size] | min end),
    compact: (if $own == "" then $size // 0 else null end),
    limits: [
        (.rate_limits.five_hour // empty | . + {minutes: 300}),
        (.rate_limits.seven_day // empty | . + {minutes: 10080})
        | select(.resets_at) | {window_minutes: .minutes, used_percent: .used_percentage, resets_at}
    ]
}'

main() {
    local folder=${JOURNAL_CONTEXT_FOLDER:-$HOME/.journal-context} settings=${CLAUDE_CONFIG_DIR:-$HOME/.claude}/settings.json
    [ -f "$settings" ] || settings=/dev/null
    HOME=/dev/null jq -r --arg own "${CLAUDE_CODE_AUTO_COMPACT_WINDOW:-}" --rawfile settings "$settings" \
        ".session_id // \"\", ($REPORT | tojson)" | keep_report "$folder"
}

# Keeps the report in the folder the hook relay reads a session's window from: the session comes first, then its report.
keep_report() {
    local session='' report=''
    read -r session || :
    [ -n "$session" ] || return 0
    read -r report || :
    [ -d "$1" ] || mkdir -p "$1"
    printf '%s\n' "$report" > "$1/$session.json"
}

main "$@"
