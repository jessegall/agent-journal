. "$JOURNAL_BUNDLE/lib/claude-login.sh"
. "$JOURNAL_BUNDLE/lib/project-tools-commands.sh"
. "$JOURNAL_BUNDLE/lib/project-skills.sh"

# The reader of how full the program's context is, which the hook relay runs.
context_usage_reader() {
    printf '%s\n' "$JOURNAL_BUNDLE/claude-context-usage.jq"
}

prepare_program() {
    local config=$1 origin=$2
    copy_project_skills "$JOURNAL_PROJECT_ROOT/.claude/skills" "$config/skills" || return 1
    write_project_commands "$config/commands" || return 1
    cp "$JOURNAL_BUNDLE/claude-journal-command.md" "$config/commands/journal.md" || return 1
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
    if is_channel_chosen "$config"; then
        write_channel_config "$config" || return 1
        # Claude asks the user to confirm the development channel at each start.
        set -- --mcp-config "$config/channel-mcp.json" --dangerously-load-development-channels server:journal-channel "$@"
    fi
    # The journal's segment wrapper, which the rewritten shell lines run, is found on the program's path.
    # Only the chat folder's settings load; the project's skills were copied into it.
    run_shown env PATH="$JOURNAL_BUNDLE/bin:$PATH" CLAUDE_CONFIG_DIR="$config" claude --setting-sources user \
        --strict-mcp-config --mcp-config "$config/journal-mcp.json" --model "$model" --effort "$effort" "$@"
}

is_channel_chosen() {
    [ "$(cat "$1/delivery-method" 2> /dev/null)" = channel ]
}

# The channel runs beside the program over its standard input and output, reading the chat folder.
write_channel_config() {
    jq -n --arg script "$JOURNAL_BUNDLE/journal-channel.sh" --arg folder "$1" \
        '{mcpServers: {"journal-channel": {command: "sh", args: [$script, $folder]}}}' > "$1/channel-mcp.json"
}
