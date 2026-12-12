. "$JOURNAL_BUNDLE/lib/claude-login.sh"
. "$JOURNAL_BUNDLE/lib/project-tools-commands.sh"

prepare_program() {
    local config=$1 origin=$2 reply=$3
    write_chat_skills "$config/skills" "$JOURNAL_PROJECT_ROOT/.claude/skills" "$reply" || return 1
    write_project_commands "$config/commands" || return 1
    jq --arg hook "$JOURNAL_BUNDLE/journal-hook.sh" --arg wake "$JOURNAL_BUNDLE/wait-for-work.sh" '
        walk(if type == "object" and has("command")
            then .command |= (sub("__HOOK__"; ($hook | @sh)) | sub("__WAKE__"; ($wake | @sh))) else . end)
    ' "$JOURNAL_BUNDLE/claude-settings.json" > "$config/settings.json" || return 1
    jq --arg origin "$origin" '.mcpServers.journal.url |= sub("^__ORIGIN__"; $origin)' \
        "$JOURNAL_BUNDLE/claude-mcp.json" > "$config/journal-mcp.json" || return 1
    write_claude_state "$config" && copy_claude_login "$config"
}

launch_program() {
    local config=$1 model=$2 effort=$3
    shift 3
    # The journal's segment wrapper, which the rewritten shell lines run, is found on the program's path.
    exec env PATH="$JOURNAL_BUNDLE/bin:$PATH" CLAUDE_CONFIG_DIR="$config" claude --setting-sources user --strict-mcp-config --mcp-config "$config/journal-mcp.json" \
        --add-dir "$JOURNAL_PROJECT_ROOT" --model "$model" --effort "$effort" "$@"
}
