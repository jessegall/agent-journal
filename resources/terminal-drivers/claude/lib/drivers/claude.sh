. "$JOURNAL_BUNDLE/lib/claude-login.sh"
. "$JOURNAL_BUNDLE/lib/project-tools-commands.sh"
. "$JOURNAL_BUNDLE/lib/project-instructions.sh"
. "$JOURNAL_BUNDLE/lib/session-folder.sh"
. "$JOURNAL_BUNDLE/lib/project-skills.sh"
. "$JOURNAL_BUNDLE/lib/claude-settings.sh"

# The reader of how full the driver's context is, which the hook relay runs.
print_usage_reader() {
    printf '%s\n' "$JOURNAL_BUNDLE/claude-context-usage.jq"
}

# What a chat keeps of the flags its user starts Claude with, as driver-flags.sh reads them.
SWITCH_FLAGS='--chrome --no-chrome --ide --verbose --brief --bare --restricted --safe-mode --ax-screen-reader'
SWITCH_FLAGS="$SWITCH_FLAGS --disable-slash-commands --strict-mcp-config --exclude-dynamic-system-prompt-sections"
VALUE_FLAGS='--agent --agents --append-system-prompt --debug-file --fallback-model -n --name --plugin-dir --plugin-url'
VALUE_FLAGS="$VALUE_FLAGS --setting-sources --settings --system-prompt --system-prompt-snapshot"
VALUE_FLAGS="$VALUE_FLAGS --remote-control-session-name-prefix"
UNATTENDED_TOOLS='agents_index artifacts_index artifacts_read automation_drafts_index automations_index
    automations_read book_pages_read books_index books_read comments_index
    design_systems_index documents_index documents_read help_read instructions_index
    integration_actions_index integration_actions_read integration_changes_read integration_definitions_read integration_proposals_read
    integrations_index integrations_read journal_invites_index machines_index memories_index
    message_reactions_add messages_create messages_index messages_read metrics_read notes_index
    notes_read overview_read plan_overview plans_index plugin_checks_read
    plugin_files_index plugin_files_read plugin_releases_read plugin_sources_index plugins_index
    processes_await processes_index processes_read profiles_index projects_index
    questions_index script_language_read scripts_read search skills_index
    skills_read stops_read system_log_index system_log_read tags_index tags_read
    task_overview tasks_index tool_descriptions_read toolkit_images_index toolkits_index
    uploads_read'
LIST_FLAGS='--add-dir --allowedTools --allowed-tools --disallowedTools --disallowed-tools --betas --mcp-config --tools'
ONCE_FLAGS='-r --resume --from-pr --fork-session --session-id --teleport --cloud --environment --file -w --worktree --tmux'
ONCE_FLAGS="$ONCE_FLAGS --bg --background -p --print --desktop -h --help -v --version --permission-mode --autocompact"
ONCE_FLAGS="$ONCE_FLAGS --allow-dangerously-skip-permissions"
OWN_SETTINGS=

# The lines of the stream that say whether the provider answers, up to where that shows.
PROVIDER_LINES='^\{"type":"(system","subtype":"api_retry|assistant|user)"'

# Keeps in LINE_SAYS whether the provider refused the turn or the turn worked by now: judge_provider_line <line>
judge_provider_line() {
    case $1 in
        *'"api_retry"') LINE_SAYS=refused ;;
        '') LINE_SAYS= ;;
        *) LINE_SAYS=worked ;;
    esac
}

prepare_driver() {
    local config=$1 origin=$2
    link_project_skills "$JOURNAL_PROJECT_ROOT/.claude/skills" "$config/skills" || return 1
    write_project_commands "$config/commands" || return 1
    cp "$JOURNAL_BUNDLE/claude-journal-command.md" "$config/commands/journal.md" || return 1
    print_claude_settings > "$config/settings.json" || return 1
    write_mcp_config "$config" "$origin" || return 1
    use_session_folder "$config" || return 1
    write_claude_state "$config"
}

# Points Claude at the instructions in the folder of the chat's session.
use_session_folder() {
    place_project_instructions "$JOURNAL_PROJECT_ROOT" "$1"
}

# Claude reaches a pinned journal through the same local relay as its hooks.
write_mcp_config() {
    if [ -n "${JOURNAL_TLS_PIN:-}" ]; then
        HOME=/dev/null jq -n --arg relay "$JOURNAL_BUNDLE/mcp-relay.sh" \
            '{mcpServers: {journal: {type: "stdio", command: "sh", args: [$relay]}}}' > "$1/journal-mcp.json"
    else
        HOME=/dev/null jq --arg origin "$2" '.mcpServers.journal.url |= sub("^__ORIGIN__"; $origin)' \
            "$JOURNAL_BUNDLE/claude-mcp.json" > "$1/journal-mcp.json"
    fi
}

# Has Claude compact the context after the tokens, for every model; with 0 it finds the size itself. What the user chooses
# later for a model goes before it: write_compact_window <chat folder> <tokens or nothing>
write_compact_window() {
    case "$2" in '' | *[!0-9]*) return 0 ;; esac
    HOME=/dev/null jq --argjson window "$2" 'del(.autoCompactWindow, .modelSettings[]?.autoCompactWindow)
        | if $window > 0 then .autoCompactWindow = $window else . end' "$1/settings.json" > "$1/settings.json.new" &&
        mv "$1/settings.json.new" "$1/settings.json"
}

# Brings along what the user chose in the last run of the chat, such as the theme. Only plain choices go: nothing that
# names a program or a folder, and never the switch that turns off every hook: copy_run_choices <config> <earlier folder>
copy_run_choices() {
    [ -f "$2/settings.json" ] || return 0
    HOME=/dev/null jq -s '
        def is_plain: type == "boolean" or type == "number" or (type == "string" and test("^[A-Za-z0-9 ()_-]+$"));
        def names_program: test("Helper|Refresh|Export|Shell|Login|^disableAllHooks$");
        .[1] as $own
        | (.[0] | with_entries(select(.key == "modelSettings" or ((.value | is_plain) and (.key | names_program | not)))))
            + $own
    ' "$2/settings.json" "$1/settings.json" > "$1/settings.json.new" && mv "$1/settings.json.new" "$1/settings.json"
}

# Claude fetches its marketplaces and plugins into a folder; all chats of this server share one, in place of one each. What
# a chat has on stays in its own settings. Its own temporary files go where the chat keeps the others.
set_claude_folders() {
    export CLAUDE_CODE_PLUGIN_CACHE_DIR="$JOURNAL_SERVER_FOLDER/claude-plugins"
    export CLAUDE_CODE_TMPDIR="${TMPDIR:-/tmp}"
}

# Claude keeps a login of its own for each folder it runs in, and renewing one ends the others. Its login folder is left
# empty at each start, so every chat uses the login the user has on this machine and Claude renews that one for all.
run_provider() {
    local config=$1 model=$2 effort=$3
    shift 3
    set_claude_folders
    write_compact_window "$config" "${JOURNAL_COMPACT_WINDOW:-}" || return 1
    if is_channel_chosen "$config"; then
        write_channel_config "$config" || return 1
        # Claude asks the user to confirm the development channel at each start.
        set -- --mcp-config "$config/channel-mcp.json" --dangerously-load-development-channels server:journal-channel "$@"
    fi
    if is_session_resumed "$config"; then
        set -- --resume "$(cat "$config/resumed")" "$@"
    fi
    # Another account's session goes on without asking; the table of screens answers it, as the switch is undocumented.
    # The journal's segment wrapper is on the path, and only the chat folder's settings load. The added prompt says who
    # writes in the chat, as Claude takes what only a hook says for the word of a stranger.
    set -- CLAUDE_CODE_DISABLE_ACCOUNT_DIALOG=1 CLAUDE_CODE_DISABLE_FEEDBACK_SURVEY=1 \
        claude --setting-sources user --strict-mcp-config --mcp-config "$config/journal-mcp.json" --model "$model" \
        --effort "$effort" ${START_OTHER_MODELS:+--fallback-model "$START_OTHER_MODELS"} \
        ${JOURNAL_WEB_FLAG:+"$JOURNAL_WEB_FLAG"} \
        --append-system-prompt "$(print_text launcher.chat_instructions)" "$@"
    if [ -n "${AGENT_LOGIN:-}" ]; then
        run_shown_with_login "$config" "$@"
        return
    fi
    run_shown env PATH="$JOURNAL_BUNDLE/bin:$PATH" CLAUDE_CONFIG_DIR="$config" CLAUDE_SECURESTORAGE_CONFIG_DIR= "$@"
}

# Runs Claude in the terminal with the setup token of the journal's account, which it gets as run_with_login gives it. The
# display keeps files of its own open, so the token is opened inside the terminal the driver runs in. What the user has in
# the environment stays there for a later start: run_shown_with_login <chat folder> <settings and command...>
run_shown_with_login() {
    local config=$1 file=$1/login writer='' status
    shift
    forget_user_account "$config" || return 1
    rm -f -- "$file"
    if [ "$(uname -s)" = Darwin ]; then
        mkfifo -m 600 "$file" || return 1
        write_login "$file" &
        writer=$!
    else
        [ ! -w /dev/shm ] || file=/dev/shm/journal-login.$$
        (umask 077 && set -C && write_login "$file") || return 1
    fi
    AGENT_LOGIN=
    run_shown env -u ANTHROPIC_API_KEY -u ANTHROPIC_AUTH_TOKEN -u ANTHROPIC_BASE_URL -u CLAUDE_CODE_OAUTH_TOKEN \
        -u CLAUDE_CODE_USE_BEDROCK -u CLAUDE_CODE_USE_FOUNDRY -u CLAUDE_CODE_USE_VERTEX \
        -u CLAUDE_SECURESTORAGE_CONFIG_DIR PATH="$JOURNAL_BUNDLE/bin:$PATH" CLAUDE_CONFIG_DIR="$config" \
        CLAUDE_CODE_OAUTH_TOKEN_FILE_DESCRIPTOR=9 sh "$JOURNAL_BUNDLE/run-with-login.sh" "$file" env "$@"
    status=$?
    # A driver that never started leaves both.
    [ -z "$writer" ] || kill "$writer" 2> /dev/null
    rm -f -- "$file"
    return "$status"
}

# Writes the token of the login to the file: write_login <file>
write_login() {
    print_login_value token | tr -d '\n' > "$1"
}

# The tools of the journal that read, search and answer, which a turn that may not skip its questions runs.
print_unattended_tools() {
    printf 'mcp__journal__%s ' $UNATTENDED_TOOLS
}

# The line on its input that gives Claude a prompt as its next turn: print_turn_message <prompt file>
print_turn_message() {
    HOME=/dev/null jq -Rsc '{type: "user", parent_tool_use_id: null, message: {role: "user", content: .}}' "$1"
}

# Turns without a window, one for each such line on the standard input, printed as JSON lines. A driver that may not skip
# its permission questions has nobody to ask, so it may only read and use the journal:
# run_turn <chat folder> <model> <effort> <session or nothing> [the driver's flags...]
run_turn() {
    local config=$1 model=$2 effort=$3 session=$4
    shift 4
    set_claude_folders
    # Reading in its own folder needs no rule.
    [ "$#" -gt 0 ] || set -- --allowedTools "$(print_unattended_tools)"
    [ -z "$session" ] || set -- --resume "$session" "$@"
    # A session another account started goes on without the screen that asks, which nobody could answer here.
    [ -z "$session" ] || ! allows_account_switch || set -- --allow-account-switch "$@"
    # A chat folder of an older client has none yet, and one is written again when what it points at is gone.
    has_project_instructions "$config" || use_session_folder "$config" || return 1
    if [ -n "${JOURNAL_CONTEXT_WINDOW:-}" ]; then
        CLAUDE_CODE_AUTO_COMPACT_WINDOW=$JOURNAL_CONTEXT_WINDOW
        export CLAUDE_CODE_AUTO_COMPACT_WINDOW
    fi
    set -- claude --print --verbose --input-format stream-json --output-format stream-json \
        --setting-sources user --strict-mcp-config --mcp-config "$config/journal-mcp.json" --model "$model" \
        --effort "$effort" ${START_OTHER_MODELS:+--fallback-model "$START_OTHER_MODELS"} \
        ${JOURNAL_WEB_FLAG:+"$JOURNAL_WEB_FLAG"} \
        --append-system-prompt "$(print_text launcher.chat_instructions)" "$@"
    if [ -n "${AGENT_LOGIN:-}" ]; then
        run_with_login "$config" "$@"
        return
    fi
    run_in_new_group env PATH="$JOURNAL_BUNDLE/bin:$PATH" CLAUDE_CONFIG_DIR="$config" CLAUDE_SECURESTORAGE_CONFIG_DIR= "$@"
}

# Whether this Claude knows the flag, as one of before 2.1.341 stops at it.
allows_account_switch() {
    case $(claude --help 2> /dev/null) in *--allow-account-switch*) return 0 ;; esac
    return 1
}

# Runs Claude with the setup token of the journal's account: run_with_login <chat folder> <command...>
# Claude reads it from a file that is gone before it starts, so no folder, argument or environment shows it. Claude keeps
# to the login folder of the chat, which has none, so a refused token never ends on the user's own login.
run_with_login() {
    local config=$1
    shift
    unset ANTHROPIC_API_KEY ANTHROPIC_AUTH_TOKEN ANTHROPIC_BASE_URL CLAUDE_CODE_OAUTH_TOKEN CLAUDE_CODE_USE_BEDROCK \
        CLAUDE_CODE_USE_FOUNDRY CLAUDE_CODE_USE_VERTEX CLAUDE_SECURESTORAGE_CONFIG_DIR
    forget_user_account "$config" || return 1
    open_login "$config" || return 1
    AGENT_LOGIN=
    run_in_new_group env PATH="$JOURNAL_BUNDLE/bin:$PATH" CLAUDE_CONFIG_DIR="$config" \
        CLAUDE_CODE_OAUTH_TOKEN_FILE_DESCRIPTOR=3 "$@"
}

# Opens the token as file 3 and removes its name. A Mac gives Claude a pipe. On Linux Claude opens the file by its number
# once more, which waits for ever on a pipe without a writer: there it is a file in memory. open_login <chat folder>
open_login() {
    local file=$1/login
    rm -f -- "$file"
    if [ "$(uname -s)" = Darwin ]; then
        mkfifo -m 600 "$file" || return 1
        write_login "$file" &
    else
        [ ! -w /dev/shm ] || file=/dev/shm/journal-login.$$
        (umask 077 && set -C && write_login "$file") || return 1
    fi
    exec 3< "$file"
    rm -f -- "$file"
}

# The state of the chat names the account the user is signed in with, which is not the one of this login.
forget_user_account() {
    HOME=/dev/null jq 'del(.oauthAccount)' "$1/.claude.json" > "$1/.claude.json.new" && mv "$1/.claude.json.new" "$1/.claude.json"
}

# Whether the turn ended as the login was refused: is_login_refused <chat folder>
is_login_refused() {
    tail -n 100 "$1/turn.jsonl" 2> /dev/null | HOME=/dev/null jq -eRn '[inputs | fromjson? | objects | select(.type == "result")] | last
        | .is_error and (.api_error_status == 401 or ((.result // "") | test("^Failed to authenticate")))' > /dev/null
}

# Whether the turn ended as nobody is signed in to Claude on this machine: is_signed_out <chat folder>
is_signed_out() {
    tail -n 100 "$1/turn.jsonl" 2> /dev/null | HOME=/dev/null jq -eRn '[inputs | fromjson? | objects | select(.type == "result")] | last
        | .is_error and ((.result // "") | test("^Not logged in"))' > /dev/null
}

is_session_resumed() {
    [ -s "$1/resumed" ]
}

is_channel_chosen() {
    [ "$(cat "$1/delivery-method" 2> /dev/null)" = channel ]
}

# The channel runs beside the driver over its standard input and output, reading the chat folder.
write_channel_config() {
    HOME=/dev/null jq -n --arg script "$JOURNAL_BUNDLE/journal-channel.sh" --arg folder "$1" \
        '{mcpServers: {"journal-channel": {command: "sh", args: [$script, $folder]}}}' > "$1/channel-mcp.json"
}

# The values of the earlier sessions screen: the newest sessions of the folder on this machine, each read only from its
# end: list_driver_sessions <folder>
list_driver_sessions() {
    local transcript
    list_newest_transcripts "$1" | while IFS= read -r transcript; do
        print_session_item "$transcript"
    done | HOME=/dev/null jq -s --arg project "$(basename "$1")" '{project: $project, sessions: .}'
}

# Copies an earlier session of the folder into the chat folder, where the driver looks for it to resume it:
# copy_driver_session <config> <folder> <session id>
copy_driver_session() {
    local from to
    from=$(list_longest_transcripts "$2" "$3")
    to=$(print_sessions_folder "$1" "$2")
    [ -f "$from" ] || return 1
    mkdir -p "$to" && cp "$from" "$to/$3.jsonl"
}

# Links the session an earlier run of a chat was last in into the new chat folder, and prints its id. That run is over, so
# nothing else writes in it: copy_run_session <config> <earlier chat folder> <folder>
copy_run_session() {
    local from to
    # shellcheck disable=SC2012
    from=$(ls -t "$(print_sessions_folder "$2" "$3")"/*.jsonl 2> /dev/null | head -n 1)
    [ -n "$from" ] || return 1
    to=$(print_sessions_folder "$1" "$3")
    mkdir -p "$to" || return 1
    ln "$from" "$to/" 2> /dev/null || cp "$from" "$to/" || return 1
    basename "$from" .jsonl
}

# Claude Code keeps a folder's sessions under its own folder, named after the path with every other sign than a letter
# or a digit as -.
print_sessions_folder() {
    printf '%s/projects/%s\n' "$1" "$(printf '%s' "$2" | tr -c 'A-Za-z0-9' '-')"
}

# The 20 sessions of the folder that changed last, newest first: list_newest_transcripts <folder>
list_newest_transcripts() {
    local transcript
    list_longest_transcripts "$1" '*' | while IFS= read -r transcript; do
        printf '%s %s\n' "$(date -r "$transcript" '+%s')" "$transcript"
    done | sort -rn | head -n 20 | cut -d ' ' -f 2-
}

# A chat carries on a copy of its session in its chat folder, so one session can stand in several places. The longest
# copy went on the furthest, and is the only one listed: list_longest_transcripts <folder> <session id or *>
list_longest_transcripts() {
    local sessions chats transcript name seen=' '
    sessions=$(print_sessions_folder "$HOME/.claude" "$1")
    chats=$(print_sessions_folder "" "$1")
    # The id is left open for the shell to fill in, and ls puts the longest first.
    # shellcheck disable=SC2012,SC2086
    ls -S "$sessions"/$2.jsonl "$JOURNAL_SERVER_FOLDER"/chats/*"$chats"/$2.jsonl 2> /dev/null | while IFS= read -r transcript; do
        name=$(basename "$transcript")
        case $seen in *" $name "*) continue ;; esac
        seen="$seen$name "
        printf '%s\n' "$transcript"
    done
}

# The run whose chat folder holds the copy of the session that went on the furthest; nothing for a session that never ran
# in a chat. The runs of one chat share the file, and the journal knows the chat by the newest: its name sorts last.
#   find_session_run <folder> <session id>
find_session_run() {
    local transcript file run found
    transcript=$(list_longest_transcripts "$1" "$2" | head -n 1)
    case $transcript in "$JOURNAL_SERVER_FOLDER"/chats/*) ;; *) return 1 ;; esac
    transcript=${transcript#"$JOURNAL_SERVER_FOLDER"/chats/}
    run=${transcript%%/*}
    file=$(print_file_id "$JOURNAL_SERVER_FOLDER/chats/$transcript")
    for found in "$JOURNAL_SERVER_FOLDER"/chats/*/"${transcript#*/}"; do
        [ "$(print_file_id "$found")" != "$file" ] || run=${found#"$JOURNAL_SERVER_FOLDER"/chats/}
    done
    printf '%s\n' "${run%%/*}"
}

# The number the file system knows a file by, which is the same under each of its names.
print_file_id() {
    # shellcheck disable=SC2012
    ls -i "$1" 2> /dev/null | sed 's/^ *\([0-9]*\) .*/\1/'
}

# A transcript is read only from its last 64 KiB, whose first line may be cut.
print_session_item() {
    local changed
    changed=$(LC_ALL=C date -r "$1" '+%d %b %H:%M')
    tail -c 65536 "$1" | tail -n +2 | HOME=/dev/null jq -R 'fromjson? // empty' |
        HOME=/dev/null jq -sc --arg key "$(basename "$1" .jsonl)" --arg changed "$changed" -f "$JOURNAL_BUNDLE/claude-session-item.jq"
}
