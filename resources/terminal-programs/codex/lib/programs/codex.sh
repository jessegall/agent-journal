. "$JOURNAL_BUNDLE/lib/project-tools-commands.sh"
. "$JOURNAL_BUNDLE/lib/personal-files.sh"

prepare_program() {
    local config=$1 origin=$2 mcp_url authentication
    link_personal_files "$HOME/.codex" "$config" AGENTS.md || return 1
    write_project_tool_skills "$config/skills" || return 1
    link_personal_entries "$HOME/.codex/skills" "$config/skills" || return 1
    write_project_commands "$config/prompts" || return 1
    link_personal_entries "$HOME/.codex/prompts" "$config/prompts" || return 1
    mcp_url="$origin/agent/mcp/v1"
    jq -Rr --arg url "$mcp_url" --arg project "$JOURNAL_PROJECT_ROOT" '
        sub("__MCP_URL__"; ($url | @json)) | sub("__PROJECT_ROOT__"; ($project | @json))
    ' "$JOURNAL_BUNDLE/codex-config.toml" > "$config/config.toml" || return 1
    jq --arg hook "$JOURNAL_BUNDLE/journal-hook.sh" '
        walk(if type == "object" and has("command")
            then .command |= sub("^journal-hook "; ("sh " + ($hook | @sh) + " ")) else . end)
    ' "$JOURNAL_BUNDLE/codex-hooks.json" > "$config/hooks.json" || return 1

    authentication="${CODEX_HOME:-$HOME/.codex}/auth.json"
    if [ -f "$authentication" ]; then
        cp "$authentication" "$config/auth.json" && chmod 600 "$config/auth.json" || return 1
    fi
}

launch_program() {
    local config=$1 model=$2 effort=$3
    shift 3
    # The bundle supplies the hooks; the program runs in the project, so its AGENTS.md and skills load as without the journal.
    set -- codex --no-daemon --dangerously-bypass-hook-trust --cd "$JOURNAL_PROJECT_ROOT" \
        --model "$model" --config "model_reasoning_effort=\"$effort\"" "$@"
    # The waiter beside the program queues a line for its conversation when work waits; it ends with the program.
    sh "$JOURNAL_BUNDLE/wait-for-work.sh" codex "$config" > /dev/null 2>&1 &
    run_shown env PATH="$JOURNAL_BUNDLE/bin:$PATH" CODEX_HOME="$config" JOURNAL_SESSION_FILE="$config/session" "$@"
}
