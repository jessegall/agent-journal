# Runs the driver of a subagent on the user's machine without a window: one turn for each line the waiter beside it hands
# over, as it hands a line to a terminal's display, all on one session.

# Starts every subagent that waits for this terminal's agent, each apart from this command, so it stays when this ends,
# and tells the journal which it started. The journal gives one again when that word is lost; it starts once. One that
# was claimed but whose start is not known, as after a crash, is neither started again nor told to have started.
start_waiting_subagents() {
    local driver values session started
    driver=$(print_parent_of "$(print_parent_of "$PPID")")
    started="$JOURNAL_SERVER_FOLDER/subagents-started"
    mkdir -p "$started"
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" |
        curl -q --config - --silent --fail --max-time 30 --request POST "$1/hooks/journal/terminal-subagents" |
        jq -c '.subagents[]' | while read -r values; do
            session=$(printf '%s' "$values" | jq -r '.session')
            if mkdir "$started/$session" 2> /dev/null; then
                start_apart "$driver" "$values" && : > "$started/$session/confirmed"
            fi
            # A plain file is the mark of an older journal command.
            [ ! -f "$started/$session" ] && [ ! -e "$started/$session/confirmed" ] || printf '%s\n' "$session"
        done | paste -sd, - | {
            read -r sessions || return 0
            printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" |
                curl -q --config - --silent --max-time 30 --request POST --data-urlencode "started=$sessions" \
                    "$1/hooks/journal/terminal-subagents" > /dev/null
        }
}

print_parent_of() {
    if [ -r "/proc/$1/status" ]; then
        sed -n 's/^PPid:[[:space:]]*//p' "/proc/$1/status"
    else
        ps -o ppid= -p "$1" | tr -d ' '
    fi
}

# The subagent gets nothing of the session it is started from: neither its key nor what its driver says of itself.
start_apart() (
    JOURNAL_PARENT_PID=$1
    export JOURNAL_PARENT_PID
    unset JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_DISPLAY_FOLDER JOURNAL_SESSION_FILE JOURNAL_CONTEXT_USAGE_READER \
        JOURNAL_MENU_FOLDER JOURNAL_MENU_OWNER CLAUDECODE CLAUDE_CONFIG_DIR CLAUDE_PID CLAUDE_EFFORT \
        CLAUDE_CODE_SESSION_ID CLAUDE_CODE_CHILD_SESSION CLAUDE_CODE_CHILD_NOTES_DIR CLAUDE_CODE_ENTRYPOINT \
        CLAUDE_CODE_EXECPATH CLAUDE_CODE_MESSAGING_SOCKET CLAUDE_CODE_MESSAGING_TOKEN CLAUDE_CODE_SESSION_ATTENDED \
        CLAUDE_CODE_STARTER_READS_FOLDER_SETTINGS
    # A driver that runs in a chat folder has its home there, which is not the user's own.
    case "${CODEX_HOME:-}" in "$JOURNAL_SERVER_FOLDER"/*) unset CODEX_HOME ;; esac
    # A Mac has no setsid; its shell makes the process group itself.
    if command -v setsid > /dev/null 2>&1; then
        printf '%s' "$2" | setsid sh "$JOURNAL_BUNDLE/launcher.sh" subagent >> "$JOURNAL_SERVER_FOLDER/subagents.log" 2>&1 &
    else
        set -m
        printf '%s' "$2" | sh "$JOURNAL_BUNDLE/launcher.sh" subagent >> "$JOURNAL_SERVER_FOLDER/subagents.log" 2>&1 &
    fi
)

# Reads the values its parent's terminal passes on, as JSON on the standard input, and starts the subagent with them.
start_subagent() {
    local values driver
    values=$(cat)
    driver=$(start_value "$values" driver)
    JOURNAL_HEADLESS=yes
    export JOURNAL_HEADLESS
    command -v "$driver" > /dev/null 2>&1 ||
        refuse_subagent "$values" "$(print_text launcher.program_missing driver "$(start_value "$values" driverLabel)")"
    SUBAGENT_PARENT_ROOT=$JOURNAL_PROJECT_ROOT
    SUBAGENT_BRANCH=$(start_value "$values" branch)
    JOURNAL_PROJECT_ROOT=$(prepare_subagent_folder "$SUBAGENT_BRANCH") ||
        refuse_subagent "$values" "$(print_text launcher.copy_failed)"
    start_driver "$1" "$values" "$(start_value "$values" token)"
}

# Ends the subagent before its first turn, with the reason for its parent: refuse_subagent <values> <reason>
refuse_subagent() {
    JOURNAL_TOKEN=$(start_value "$1" token)
    JOURNAL_ORIGIN_FILE="$JOURNAL_SERVER_FOLDER/origin"
    end_chat_run "$2"
    exit 1
}

# The turns of the subagent until its parent's driver ends, the journal ends its run, or a turn fails:
# run_headless <driver> <chat folder> <model> <effort> [the driver's flags...]
run_headless() {
    local driver=$1 config=$2 model=$3 effort=$4 waiter session failure=''
    shift 4
    JOURNAL_DISPLAY_FOLDER="$config/display"
    export JOURNAL_DISPLAY_FOLDER
    mkdir -p "$JOURNAL_DISPLAY_FOLDER"
    session=$(cat "$config/resumed" 2> /dev/null)
    sh "$JOURNAL_BUNDLE/wait-for-work.sh" "$driver" "$config" "$JOURNAL_PROJECT_ROOT" > /dev/null 2>&1 &
    waiter=$!
    while [ -z "$failure" ] && is_subagent_wanted "$config"; do
        if [ -s "$JOURNAL_DISPLAY_FOLDER/wake-line" ]; then
            mv "$JOURNAL_DISPLAY_FOLDER/wake-line" "$config/prompt"
            run_headless_turn "$config" "$model" "$effort" "$session" "$@" || failure=$(read_turn_failure "$config")
            session=$(read_turn_session "$config" "$session")
            printf '%s\n' "$session" > "$config/session"
        else
            sleep 1
        fi
    done
    kill "$waiter" 2> /dev/null
    rm -f -- "$config/disconnected"
    HEADLESS_FAILURE=$failure
}

# Whether its parent's driver still runs and the journal still knows its run.
is_subagent_wanted() {
    [ -d "$1" ] && [ ! -e "$1/disconnected" ] || return 1
    [ -z "${JOURNAL_PARENT_PID:-}" ] || kill -0 "$JOURNAL_PARENT_PID" 2> /dev/null
}

# One turn in a process group of its own, so a stop ends all it started; fails when the driver did, but not for a stop.
run_headless_turn() {
    local config=$1 turn stopped='' status
    # A Mac has no setsid; its shell makes the group itself, which one on Linux does only in a terminal.
    command -v setsid > /dev/null 2>&1 || set -m
    run_turn "$@" < "$config/prompt" > "$config/turn.jsonl" 2> "$config/turn.errors" &
    turn=$!
    set +m
    rm -f -- "$JOURNAL_DISPLAY_FOLDER/interrupt"
    while kill -0 "$turn" 2> /dev/null; do
        if [ -e "$JOURNAL_DISPLAY_FOLDER/interrupt" ] || ! is_subagent_wanted "$config"; then
            rm -f -- "$JOURNAL_DISPLAY_FOLDER/interrupt"
            stopped=yes
            kill -s TERM -- "-$turn" 2> /dev/null
        fi
        sleep 1
    done
    wait "$turn" 2> /dev/null
    status=$?
    [ -n "$stopped" ] || [ "$status" -eq 0 ]
}

# Runs the driver in the place of this shell, as the first of its own process group: run_in_own_group <command...>
run_in_own_group() {
    ! command -v setsid > /dev/null 2>&1 || exec setsid "$@"
    exec "$@"
}

# The session the turn ran in, as the driver itself names it, or else the one before.
read_turn_session() {
    local session
    session=$(tail -n 100 "$1/turn.jsonl" 2> /dev/null | jq -rR 'fromjson? | objects | .session_id // empty' | tail -n 1)
    # Codex names its conversation only in the first line of a turn.
    [ -n "$session" ] || session=$(head -n 5 "$1/turn.jsonl" 2> /dev/null | jq -rR 'fromjson? | objects | .thread_id // empty' | head -n 1)
    printf '%s' "${session:-$2}"
}

# Why the driver ended its turn with an error, in its own words.
read_turn_failure() {
    local reason
    reason=$(tail -n 100 "$1/turn.jsonl" 2> /dev/null | jq -rR 'fromjson? | objects
        | if .type == "result" and .is_error then .result
          elif .type == "turn.failed" then .error.message
          elif .type == "error" then .message
          else empty end | strings' | tail -n 1)
    [ -n "$reason" ] || reason=$(grep . "$1/turn.errors" 2> /dev/null | tail -n 1)
    printf '%s' "${reason:-$(print_text launcher.turn_failed)}" | cut -c1-1000
}

# The folder the subagent works in: its parent's when it has no branch, or a copy of the project of its own, which is
# there again under the same name when the subagent is started again.
prepare_subagent_folder() {
    local branch=$1 copy
    if [ -z "$branch" ]; then
        printf '%s\n' "$JOURNAL_PROJECT_ROOT"
        return 0
    fi
    copy=$(print_subagent_copy "$branch")
    if [ ! -d "$copy" ]; then
        mkdir -p "$(dirname "$copy")" || return 1
        make_subagent_copy "$branch" "$copy" > /dev/null 2>&1 || return 1
    fi
    printf '%s\n' "$copy"
}

print_subagent_copy() {
    printf '%s/.local/share/journal/worktrees/%s/%s\n' \
        "$HOME" "$(printf '%s' "$1" | tr / -)" "$(basename "$JOURNAL_PROJECT_ROOT")"
}

# The copy on the branch of its earlier work, or on a new one from the project's current commit.
make_subagent_copy() {
    git -C "$JOURNAL_PROJECT_ROOT" worktree prune
    if git -C "$JOURNAL_PROJECT_ROOT" show-ref --verify --quiet "refs/heads/$1"; then
        git -C "$JOURNAL_PROJECT_ROOT" worktree add "$2" "$1"
    else
        git -C "$JOURNAL_PROJECT_ROOT" worktree add -b "$1" "$2" HEAD
    fi
    copy_agent_guides "$JOURNAL_PROJECT_ROOT" "$2"
}

# The project's instructions and skills for agents that git leaves out (AGENTS.md that CLAUDE.md names, and the folders
# .claude, .agents and .codex), but not the worktrees, the local approvals or locks of this computer; a worktree or copy
# lacks them otherwise, and its agent would work without the user's instructions.
copy_agent_guides() {
    local item
    remove_journal_skills "$1"
    for item in AGENTS.md CLAUDE.md CLAUDE.local.md .agents .codex; do
        copy_missing "$1" "$item" "$2"
    done
    [ -d "$1/.claude" ] || return 0
    mkdir -p "$2/.claude"
    for item in "$1"/.claude/*; do
        case "${item##*/}" in
            worktrees | settings.local.json | *.lock) ;;
            *) copy_missing "$1" ".claude/${item##*/}" "$2" ;;
        esac
    done
    return 0
}

# Takes away the skill folders named journal-* that git ignores, which an earlier journal left in the project: the journal
# owns that prefix and gives each agent its own skills, so an old copy never shows beside them.
remove_journal_skills() {
    local folder
    for folder in "$1"/.claude/skills/journal-* "$1"/.agents/skills/journal-*; do
        [ -d "$folder" ] || continue
        git -C "$1" check-ignore -q "${folder#"$1"/}" && rm -rf "$folder"
    done
    return 0
}

# Copies a file or folder of the project that git ignores to where none stands yet; one git does not ignore is the user's
# own work, which an agent could commit.
copy_missing() {
    if [ -e "$1/$2" ] && [ ! -e "$3/$2" ] && git -C "$1" check-ignore -q "$2"; then
        cp -R "$1/$2" "$3/$2"
    fi
}

# Ends the commands the journal ran beside the chat, each with everything it started; fails when one still runs.
#   end_left_processes <chat folder>
end_left_processes() {
    local file left=0
    # One whose command did not start yet finds the stop and never runs.
    for file in "$1"/processes/*.log.runner; do
        [ ! -f "$file" ] || : > "${file%.runner}.stop"
    done
    for file in "$1"/processes/*.log.pid; do
        [ -f "$file" ] || continue
        # Beside this script, as reading the other would give this one its names.
        sh -c '. "$1" && end_tree "$2" && ! kill -0 "$2" 2> /dev/null' \
            - "$JOURNAL_BUNDLE/lib/end-programs.sh" "$(cat "$file")" || left=1
    done
    return "$left"
}

# Takes the copy and its branch away once nothing in them is missing from the project; git itself keeps both otherwise.
remove_finished_copy() {
    [ -n "${SUBAGENT_BRANCH:-}" ] || return 0
    cd "$SUBAGENT_PARENT_ROOT" || return 0
    git merge-base --is-ancestor "$SUBAGENT_BRANCH" HEAD 2> /dev/null || return 0
    git worktree remove "$JOURNAL_PROJECT_ROOT" 2> /dev/null || return 0
    git branch -d "$SUBAGENT_BRANCH" > /dev/null 2>&1
    rmdir "$(dirname "$JOURNAL_PROJECT_ROOT")" 2> /dev/null || :
}

# It goes on in the session of its last run, whose files are copied into its new chat folder.
copy_subagent_session() {
    local config=$1 earlier kept
    case "$2" in '' | *[!0-9A-Za-z]*) return 0 ;; esac
    earlier="$(print_chats_folder)/$2"
    [ -s "$earlier/session" ] || return 0
    for kept in projects sessions; do
        [ ! -d "$earlier/$kept" ] || cp -R "$earlier/$kept" "$config/" || return 0
    done
    cp "$earlier/session" "$config/resumed"
}
