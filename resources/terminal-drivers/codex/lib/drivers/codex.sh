. "$JOURNAL_BUNDLE/lib/project-tools-commands.sh"
. "$JOURNAL_BUNDLE/lib/project-skills.sh"
. "$JOURNAL_BUNDLE/lib/newest-script.sh"
. "$JOURNAL_BUNDLE/lib/sign-ins/codex.sh"

# The project's tools as Codex skills: each command file a skill folder that Codex runs only when asked by name.
write_project_tool_skills() {
    local target=$1 command name folder
    for command in "$JOURNAL_BUNDLE"/commands/*.md; do
        name=${command##*/}
        name=${name%.md}
        folder="$target/$name"
        # A skill of the project under that name is a link, and nothing is written through it.
        [ ! -L "$folder" ] || rm -f -- "$folder" || return 1
        mkdir -p "$folder/agents" || return 1
        {
            printf '%s\n' '---' "name: $name"
            sed -e '1d' -e '/^argument-hint:/d' -e '/^Arguments: \$ARGUMENTS$/d' "$command"
        } > "$folder/SKILL.md" || return 1
        printf '%s\n' 'policy:' '  allow_implicit_invocation: false' > "$folder/agents/openai.yaml" || return 1
    done
}

# The reader of how full the driver's context is, which the hook relay runs.
print_usage_reader() {
    printf '%s\n' "$JOURNAL_BUNDLE/codex-context-usage.jq"
}

prepare_driver() {
    local config=$1 origin=$2 mcp_url authentication
    link_project_skills "$JOURNAL_PROJECT_ROOT/.agents/skills" "$config/skills" || return 1
    link_project_skills "$JOURNAL_PROJECT_ROOT/.codex/skills" "$config/skills" || return 1
    write_project_tool_skills "$config/skills" || return 1
    write_project_commands "$config/prompts" || return 1
    # Codex knows only its own slash commands, so /prompts:journal sends /journal, which the hook answers.
    cp "$JOURNAL_BUNDLE/codex-journal-prompt.md" "$config/prompts/journal.md" || return 1
    mcp_url="$origin/agent/mcp/v1"
    jq -Rr --arg url "$mcp_url" --arg project "$JOURNAL_PROJECT_ROOT" '
        sub("__MCP_URL__"; ($url | @json)) | sub("__PROJECT_ROOT__"; ($project | @json))
    ' "$JOURNAL_BUNDLE/codex-config.toml" > "$config/journal.toml" || return 1
    jq --arg hook "$(print_script_command journal-hook.sh)" '
        walk(if type == "object" and has("command")
            then .command |= sub("^journal-hook "; ("sh " + $hook + " ")) else . end)
    ' "$JOURNAL_BUNDLE/codex-hooks.json" > "$config/hooks.json" || return 1

    authentication=$(print_own_sign_in) || return 1
    # Codex reads and renews the sign-in through the link.
    [ ! -f "$authentication" ] || ln -s "$authentication" "$config/auth.json" || return 1
}

# Writes the settings Codex starts with in the chat folder: those of this run, then those of every chat, as a setting
# without a table stands above the tables: write_settings <chat folder> <effort> <sandbox mode> [tokens to compact after]
write_settings() {
    {
        printf 'model_reasoning_effort = "%s"\nsandbox_mode = "%s"\n' "$2" "$3"
        [ -z "${JOURNAL_WEB_FLAG:-}" ] || printf 'web_search = "disabled"\n'
        [ -z "${4:-}" ] || printf 'model_auto_compact_token_limit = %s\n' "$4"
        cat "$1/journal.toml"
    } > "$1/config.toml"
}

run_provider() {
    local config=$1 model=$2 effort=$3
    shift 3
    write_settings "$config" "$effort" workspace-write || return 1
    # The bundle supplies the hooks; the driver runs in the project, so its AGENTS.md loads; its skills are linked in the chat folder.
    set -- codex --no-daemon --dangerously-bypass-hook-trust --cd "$JOURNAL_PROJECT_ROOT" \
        --model "$model" "$@"
    # The waiter beside the driver hands it a line when work waits.
    run_shown env PATH="$JOURNAL_BUNDLE/bin:$PATH" CODEX_HOME="$config" JOURNAL_SESSION_FILE="$config/session" \
        sh "$JOURNAL_BUNDLE/run-with-waiter.sh" codex "$config" "$@"
}

# One turn without a window, of the prompt on the standard input, which prints what happens as JSON lines. A driver that
# may not skip its permission questions has nobody to ask, so it only reads:
# run_turn <chat folder> <model> <effort> <session or nothing> [the driver's flags...]
run_turn() {
    local config=$1 model=$2 effort=$3 session=$4 sandbox=workspace-write
    shift 4
    [ "$#" -gt 0 ] || sandbox=read-only
    write_settings "$config" "$effort" "$sandbox" "${JOURNAL_CONTEXT_WINDOW:-}" || return 1
    set -- --json --skip-git-repo-check --dangerously-bypass-hook-trust --model "$model" "$@" -
    [ -z "$session" ] || set -- resume "$session" "$@"
    cd "$JOURNAL_PROJECT_ROOT" || return 1
    run_in_own_group env PATH="$JOURNAL_BUNDLE/bin:$PATH" CODEX_HOME="$config" \
        JOURNAL_SESSION_FILE="$config/session" codex exec "$@"
}
