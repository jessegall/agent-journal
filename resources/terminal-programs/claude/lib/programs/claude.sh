. "$JOURNAL_BUNDLE/lib/claude-login.sh"
. "$JOURNAL_BUNDLE/lib/project-tools-commands.sh"
. "$JOURNAL_BUNDLE/lib/personal-files.sh"

prepare_program() {
    local config=$1 origin=$2
    link_personal_files "$HOME/.claude" "$config" CLAUDE.md skills agents || return 1
    write_project_commands "$config/commands" || return 1
    cp "$JOURNAL_BUNDLE/claude-journal-command.md" "$config/commands/journal.md" || return 1
    link_personal_entries "$HOME/.claude/commands" "$config/commands" || return 1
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
    # It runs in the project, so the project's own instructions, skills and settings load as they do without the journal.
    run_shown env PATH="$JOURNAL_BUNDLE/bin:$PATH" CLAUDE_CONFIG_DIR="$config" claude --setting-sources user,project,local \
        --strict-mcp-config --mcp-config "$config/journal-mcp.json" --model "$model" --effort "$effort" "$@"
}

is_channel_chosen() {
    [ "$(cat "$1/wake-way" 2> /dev/null)" = channel ]
}

# The channel runs beside the program over its standard input and output, reading the chat folder.
write_channel_config() {
    jq -n --arg script "$JOURNAL_BUNDLE/journal-channel.sh" --arg folder "$1" \
        '{mcpServers: {"journal-channel": {command: "sh", args: [$script, $folder]}}}' > "$1/channel-mcp.json"
}
