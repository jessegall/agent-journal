. "$JOURNAL_BUNDLE/lib/project-tools-commands.sh"
. "$JOURNAL_BUNDLE/lib/project-skills.sh"
. "$JOURNAL_BUNDLE/lib/session-folder.sh"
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
        } > "$folder/SKILL.md.$$" && mv -f -- "$folder/SKILL.md.$$" "$folder/SKILL.md" || return 1
        printf '%s\n' 'policy:' '  allow_implicit_invocation: false' > "$folder/agents/openai.yaml" || return 1
    done
}

# Codex names the folder of each skill in the session, by its real path. So the skills stand in the folder of the chat's
# session, whose path stays while the session lives, and the chat's skill folder is a link to it.
use_session_folder() {
    local skills
    skills=$(print_session_folder "$1") || return 1
    skills=$skills/skills
    mkdir -p "$skills" || return 1
    # A child agent may read what stands here, so it gets no skill that leads out of the project.
    local within=
    [ "${JOURNAL_HEADLESS:-}" != yes ] || within=$JOURNAL_PROJECT_ROOT
    link_project_skills "$JOURNAL_PROJECT_ROOT/.agents/skills" "$skills" "$within" || return 1
    link_project_skills "$JOURNAL_PROJECT_ROOT/.codex/skills" "$skills" "$within" || return 1
    write_project_tool_skills "$skills" || return 1
    [ ! -L "$1/skills" ] || rm -f -- "$1/skills" || return 1
    ln -s "$skills" "$1/skills"
}

# The reader of how full the driver's context is, which the hook relay runs.
print_usage_reader() {
    printf '%s\n' "$JOURNAL_BUNDLE/codex-context-usage.jq"
}

# What a chat keeps of the flags its user starts Codex with, as driver-flags.sh reads them.
SWITCH_FLAGS='--oss --search --strict-config --no-alt-screen --no-daemon'
VALUE_FLAGS='-c --config --enable --disable --remote --remote-auth-token-env --local-provider -p --profile --add-dir'
LIST_FLAGS=
ONCE_FLAGS='-i --image -C --cd --worktree --cloud --env -h --help -V --version -s --sandbox -a --ask-for-approval'
ONCE_FLAGS="$ONCE_FLAGS --approve-for-me --dangerously-bypass-hook-trust"
OWN_SETTINGS='model model_reasoning_effort approval_policy sandbox_mode model_auto_compact_token_limit'

# The lines of the stream that say whether the provider answers, up to where that shows.
PROVIDER_LINES='^\{"type":"(error","message":"|turn\.failed","error":\{"message":")[^"]{0,200}'
PROVIDER_LINES="$PROVIDER_LINES"'|^\{"type":"item\.(started|completed)","item":\{"id":"[^"]*","type":"[a-z_]*"'

# Keeps in LINE_SAYS whether the provider refused the turn or the turn worked by now; blank for a line that says
# neither, such as a thought, a warning or a limit that is used up: judge_provider_line <line>
judge_provider_line() {
    LINE_SAYS=
    case $1 in
        '{"type":"item'*'"type":"reasoning"' | '{"type":"item'*'"type":"error"') ;;
        '{"type":"item'*) LINE_SAYS=worked ;;
        *econnecting* | *overloaded* | *'at capacity'* | *'high demand'* | *'Too Many Requests'* | \
            *'Service Unavailable'* | *'stream disconnected'* | *'error sending request'*) LINE_SAYS=refused ;;
    esac
}

prepare_driver() {
    local config=$1 origin=$2 transport authentication
    use_session_folder "$config" || return 1
    write_project_commands "$config/prompts" || return 1
    # Codex knows only its own slash commands, so /prompts:journal sends /journal, which the hook answers.
    cp "$JOURNAL_BUNDLE/codex-journal-prompt.md" "$config/prompts/journal.md" || return 1
    transport=$(print_mcp_transport "$origin") || return 1
    HOME=/dev/null jq -Rr --arg transport "$transport" --arg project "$JOURNAL_PROJECT_ROOT" '
        sub("__MCP_TRANSPORT__"; $transport) | sub("__PROJECT_ROOT__"; ($project | @json))
    ' "$JOURNAL_BUNDLE/codex-config.toml" > "$config/journal.toml" || return 1
    HOME=/dev/null jq --arg hook "$(print_script_command journal-hook.sh)" '
        walk(if type == "object" and has("command")
            then .command |= sub("^/usr/local/bin/journal-hook "; ("sh " + $hook + " ")) else . end)
    ' "$JOURNAL_BUNDLE/codex-hooks.json" > "$config/hooks.json" || return 1

    authentication=$(print_own_sign_in) || return 1
    # Codex reads and renews the sign-in through the link.
    [ ! -f "$authentication" ] || ln -s "$authentication" "$config/auth.json" || return 1
}

# Codex reaches a pinned journal through the same local relay as its hooks.
print_mcp_transport() {
    if [ -n "${JOURNAL_TLS_PIN:-}" ]; then
        HOME=/dev/null jq -nr --arg relay "$JOURNAL_BUNDLE/mcp-relay.sh" '
            "command = \"sh\"\nargs = \([ $relay ] | @json)\n"
            + "env_vars = [\"JOURNAL_TOKEN\", \"JOURNAL_TLS_PIN\", \"JOURNAL_ORIGIN_FILE\"]"'
    else
        HOME=/dev/null jq -nr --arg url "$1/agent/mcp/v1" '"url = \($url | @json)\nbearer_token_env_var = \"JOURNAL_TOKEN\""'
    fi
}

# Takes the conversation of an earlier run of the chat that ran without a window, and prints its id; a run in a terminal
# starts a new one: copy_run_session <config> <earlier chat folder> <folder>
copy_run_session() {
    [ -e "$2/headless" ] && [ -s "$2/session" ] && [ -d "$2/sessions" ] || return 1
    mkdir -p "$1/sessions" && link_files "$2/sessions" "$1/sessions" || return 1
    head -n 1 "$2/session"
}

# Writes the settings Codex starts with in the chat folder: those of this run, then those of every chat, as a setting
# without a table stands above the tables: write_settings <chat folder> <effort> <sandbox mode> [tokens to compact after]
write_settings() {
    {
        printf 'model_reasoning_effort = "%s"\nsandbox_mode = "%s"\n' "$2" "$3"
        [ -z "${JOURNAL_WEB_FLAG:-}" ] || printf 'web_search = "disabled"\n'
        [ "${4:-0}" = 0 ] || printf 'model_auto_compact_token_limit = %s\n' "$4"
        [ ! -f "$1/choices.toml" ] || cat "$1/choices.toml"
        cat "$1/journal.toml"
    } > "$1/config.toml"
}

# Brings along what the user chose in the last run of the chat: its fast mode. The model, the effort and the window come
# from the journal: copy_run_choices <config> <earlier folder>
copy_run_choices() {
    [ -f "$2/config.toml" ] || return 0
    grep -E '^service_tier = "[a-z]+"$' "$2/config.toml" > "$1/choices.toml" || rm -f "$1/choices.toml"
}

# Has Codex trust the hooks of the journal alone, by the hash Codex itself gives of each; a hook of the project then runs
# only after the user's review. Prints the flag that trusts every hook when Codex does not name them all:
# print_trust_flag <chat folder>
print_trust_flag() {
    local config=$1 answer="$1/hook-hashes.json" trusted
    ask_for_hashes "$config" "$answer"
    trusted=$(HOME=/dev/null jq -r '
        select(.id == 2) | .result.data[0].hooks[] | select(.source == "user")
            | "\n[hooks.state.\(.key | @json)]\ntrusted_hash = \(.currentHash | @json)"
    ' "$answer" 2> /dev/null) || trusted=
    if [ "$(printf '%s\n' "$trusted" | grep -c '^trusted_hash = "')" = "$(count_own_hooks "$config")" ]; then
        printf '%s\n' "$trusted" >> "$config/config.toml"
    else
        printf '%s\n' --dangerously-bypass-hook-trust
    fi
}

# How many hooks the journal gives Codex in the chat folder.
count_own_hooks() {
    HOME=/dev/null jq '[.hooks[][].hooks[]] | length' "$1/hooks.json" 2> /dev/null || printf '%s\n' -1
}

# Has the app server of Codex write its answer in the file, on the settings of the chat folder. It answers within a second
# and ends with its input. One that does not is stopped, so a terminal always opens. The file is gone when Codex ended
# without an answer, which also ends the wait of the question: ask_for_hashes <chat folder> <file>
ask_for_hashes() {
    local asked round=0
    : > "$2"
    { print_hook_question 2> /dev/null; wait_for_hashes "$2"; } | CODEX_HOME="$1" codex app-server > "$2" 2> /dev/null &
    asked=$!
    wait_for_hashes "$2" "$asked"
    while [ "$round" -lt 20 ] && kill -0 "$asked" 2> /dev/null; do
        sleep 0.1
        round=$((round + 1))
    done
    kill "$asked" 2> /dev/null || :
    has_hashes "$2" || rm -f -- "$2"
    wait "$asked" 2> /dev/null || :
}

# Whether the answer of Codex stands in the file: has_hashes <file>
has_hashes() {
    grep -qs '"id":2' "$1"
}

# Asks the app server of Codex for every hook it finds in the project, with its hash.
print_hook_question() {
    HOME=/dev/null jq -nc --arg folder "$JOURNAL_PROJECT_ROOT" '
        {id: 1, method: "initialize", params: {
            clientInfo: {name: "journal", version: "1"}, capabilities: {experimentalApi: true}
        }},
        {method: "initialized"},
        {id: 2, method: "hooks/list", params: {cwds: [$folder]}}
    '
}

# Waits until the answer stands in the file, the file is gone or the process ended, for at most five seconds:
# wait_for_hashes <file> [process]
wait_for_hashes() {
    local round=0
    while [ "$round" -lt "${JOURNAL_HASH_ROUNDS:-50}" ] && [ -f "$1" ] && ! has_hashes "$1" &&
        kill -0 "${2:-$$}" 2> /dev/null; do
        sleep 0.1
        round=$((round + 1))
    done
}

run_provider() {
    local config=$1 model=$2 effort=$3 trust
    shift 3
    # Set when the chat went on without a window meanwhile, whose conversation this one takes over.
    [ ! -s "$config/resumed" ] || set -- resume "$(cat "$config/resumed")" "$@"
    write_settings "$config" "$effort" workspace-write "${JOURNAL_COMPACT_WINDOW:-}" || return 1
    # The hook relay counts how full the context is from the same size.
    [ "${JOURNAL_COMPACT_WINDOW:-0}" = 0 ] || export JOURNAL_CONTEXT_WINDOW="$JOURNAL_COMPACT_WINDOW"
    trust=$(print_trust_flag "$config")
    # The bundle supplies the hooks; the driver runs in the project, so its AGENTS.md loads; its skills are linked in the chat folder.
    set -- codex --no-daemon ${trust:+"$trust"} --cd "$JOURNAL_PROJECT_ROOT" --model "$model" "$@"
    # The waiter beside the driver hands it a line when work waits.
    run_shown env PATH="$JOURNAL_BUNDLE/bin:$PATH" CODEX_HOME="$config" JOURNAL_SESSION_FILE="$config/session" \
        sh "$JOURNAL_BUNDLE/run-with-waiter.sh" codex "$config" "$@"
}

# The servers of the project's own Codex settings that run a program inside one of its running services, which every
# turn without a window would start anew: print_service_servers <settings>
print_service_servers() {
    local line name= command= exec=
    [ -f "$1" ] || return 0
    while IFS= read -r line || [ -n "$line" ]; do
        case $line in
            '['*)
                name= command= exec=
                case $line in '[mcp_servers.'*']')
                    name=${line#'[mcp_servers.'}
                    name=${name%']'}
                    name=${name#'"'}
                    name=${name%'"'}
                esac
                ;;
            'command = "docker'*) command=yes ;;
            'args = '*'"exec"'*) exec=yes ;;
        esac
        [ -z "$name" ] || [ -z "$command" ] || [ -z "$exec" ] || { printf '%s\n' "$name" && name=; }
    done < "$1"
}

# One turn without a window, of the prompt on the standard input, which prints what happens as JSON lines. A driver that
# may not skip its permission questions has nobody to ask, so it only reads:
# run_turn <chat folder> <model> <effort> <session or nothing> [the driver's flags...]
run_turn() {
    local config=$1 model=$2 effort=$3 session=$4 sandbox=workspace-write trust server
    shift 4
    [ "$#" -gt 0 ] || sandbox=read-only
    for server in $(print_service_servers "$JOURNAL_PROJECT_ROOT/.codex/config.toml"); do
        set -- "$@" -c "mcp_servers.$server.enabled=false"
    done
    write_settings "$config" "$effort" "$sandbox" "${JOURNAL_CONTEXT_WINDOW:-}" || return 1
    trust=$(print_trust_flag "$config")
    set -- --json --skip-git-repo-check ${trust:+"$trust"} --model "$model" "$@" -
    [ -z "$session" ] || set -- resume "$session" "$@"
    cd "$JOURNAL_PROJECT_ROOT" || return 1
    run_in_new_group env PATH="$JOURNAL_BUNDLE/bin:$PATH" CODEX_HOME="$config" \
        JOURNAL_SESSION_FILE="$config/session" codex exec "$@"
}

# Whether the turn ended as the login was refused: is_login_refused <chat folder>
is_login_refused() {
    tail -n 100 "$1/turn.jsonl" 2> /dev/null | HOME=/dev/null jq -eRn '[inputs | fromjson? | objects | select(.type == "turn.failed")]
        | last | (.error.message // "") | ascii_downcase
        | test("401 unauthorized|unauthorized \\(401\\)|token expired|token has expired|refresh token")' > /dev/null
}

# Whether nobody is signed in to Codex on this machine: is_signed_out <chat folder>
is_signed_out() {
    ! CODEX_HOME=$1 codex login status < /dev/null > /dev/null 2>&1
}
