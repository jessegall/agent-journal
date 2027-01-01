# Prepares Claude Code's private state on the host that runs the chat.

write_claude_state() {
    local config=$1 account
    account="$HOME/.claude.json"
    if [ ! -r "$account" ]; then account=/dev/null; fi
    HOME=/dev/null jq -n --arg project "$JOURNAL_PROJECT_ROOT" --rawfile account "$account" \
        -f "$JOURNAL_BUNDLE/claude-state.jq" > "$config/.claude.json"
}
