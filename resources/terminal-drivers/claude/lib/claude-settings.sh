# The settings the journal gives Claude in the folder of a chat. Claude reads them again when they change, so a chat that
# runs takes later hooks without a new start. Needs newest-script.sh.

. "$JOURNAL_BUNDLE/lib/newest-script.sh"

# The settings of this client, each command naming the newest script.
print_claude_settings() {
    HOME=/dev/null jq --arg hook "$(print_script_command journal-hook.sh)" --arg wake "$(print_script_command wait-for-work.sh)" \
        --arg status "$(print_script_command claude-status-line.sh)" '
        walk(if type == "object" and has("command")
            then .command |= (sub("__HOOK__"; $hook) | sub("__WAKE__"; $wake) | sub("__STATUS__"; $status)) else . end)
    ' "$JOURNAL_BUNDLE/claude-settings.json"
}

# Puts the settings of this client over those of a chat that runs, as at its start. All else in them, such as what the user
# chose, stays; settings that have them already are left alone: renew_claude_settings <chat folder>
renew_claude_settings() (
    umask 077
    [ -f "$1/settings.json" ] || exit 0
    trap 'rm -f -- "$1/settings.json.new"' EXIT
    print_claude_settings | HOME=/dev/null jq --slurpfile chosen "$1/settings.json" '$chosen[0] + .' \
        > "$1/settings.json.new" || exit 1
    [ "$(HOME=/dev/null jq -cS . "$1/settings.json.new")" = "$(HOME=/dev/null jq -cS . "$1/settings.json")" ] ||
        mv -f "$1/settings.json.new" "$1/settings.json"
)
