# Runs the driver of a subagent on the user's machine without a window: one turn for each line the waiter beside it hands
# over, as it hands a line to a terminal's display, all on one session.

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
    sh "$JOURNAL_BUNDLE/wait-for-work.sh" "$driver" "$config" > /dev/null 2>&1 &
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
    session=$(jq -rR 'fromjson? | objects | .session_id // .thread_id // empty' "$1/turn.jsonl" 2> /dev/null | head -n 1)
    printf '%s' "${session:-$2}"
}

# Why the driver ended its turn with an error, in its own words.
read_turn_failure() {
    local reason
    reason=$(jq -rR 'fromjson? | objects
        | if .type == "result" and .is_error then .result
          elif .type == "turn.failed" then .error.message
          elif .type == "error" then .message
          else empty end | strings' "$1/turn.jsonl" 2> /dev/null | tail -n 1)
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
