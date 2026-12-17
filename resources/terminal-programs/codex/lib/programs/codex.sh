. "$JOURNAL_BUNDLE/lib/project-tools-commands.sh"
. "$JOURNAL_BUNDLE/lib/project-skills.sh"

# The project's tools as Codex skills: each command file a skill folder that Codex runs only when asked by name.
write_project_tool_skills() {
    local target=$1 command name folder
    for command in "$JOURNAL_BUNDLE"/commands/*.md; do
        name=${command##*/}
        name=${name%.md}
        folder="$target/$name"
        mkdir -p "$folder/agents" || return 1
        {
            printf '%s\n' '---' "name: $name"
            sed -e '1d' -e '/^argument-hint:/d' -e '/^Arguments: \$ARGUMENTS$/d' "$command"
        } > "$folder/SKILL.md" || return 1
        printf '%s\n' 'policy:' '  allow_implicit_invocation: false' > "$folder/agents/openai.yaml" || return 1
    done
}

# The reader of how full the program's context is, which the hook relay runs.
context_usage_reader() {
    printf '%s\n' "$JOURNAL_BUNDLE/codex-context-usage.jq"
}

prepare_program() {
    local config=$1 origin=$2 mcp_url authentication
    copy_project_skills "$JOURNAL_PROJECT_ROOT/.agents/skills" "$config/skills" || return 1
    copy_project_skills "$JOURNAL_PROJECT_ROOT/.codex/skills" "$config/skills" || return 1
    write_project_tool_skills "$config/skills" || return 1
    write_project_commands "$config/prompts" || return 1
    # Codex knows only its own slash commands, so /prompts:journal sends /journal, which the hook answers.
    cp "$JOURNAL_BUNDLE/codex-journal-prompt.md" "$config/prompts/journal.md" || return 1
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
    # The bundle supplies the hooks; the program runs in the project, so its AGENTS.md loads; its skills were copied into the chat folder.
    set -- codex --no-daemon --dangerously-bypass-hook-trust --cd "$JOURNAL_PROJECT_ROOT" \
        --model "$model" --config "model_reasoning_effort=\"$effort\"" "$@"
    # The waiter beside the program queues a line for its conversation when work waits; it ends with the program.
    sh "$JOURNAL_BUNDLE/wait-for-work.sh" codex "$config" > /dev/null 2>&1 &
    run_shown env PATH="$JOURNAL_BUNDLE/bin:$PATH" CODEX_HOME="$config" JOURNAL_SESSION_FILE="$config/session" "$@"
}
