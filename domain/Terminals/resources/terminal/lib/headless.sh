# Runs the driver of a subagent on the user's machine without a window: one turn for each line the waiter beside it hands
# over, as it hands a line to a terminal's display, all on one session.

# Reads the values its parent's terminal passes on, as JSON on the standard input, and starts the subagent with them.
start_subagent() {
    local values driver
    values=$(cat)
    driver=$(start_value "$values" driver)
    JOURNAL_HEADLESS=yes
    export JOURNAL_HEADLESS
    if ! command -v "$driver" > /dev/null 2>&1; then
        JOURNAL_TOKEN=$(start_value "$values" token)
        JOURNAL_ORIGIN_FILE="$JOURNAL_SERVER_FOLDER/origin"
        end_chat_run "$(print_text launcher.program_missing driver "$(start_value "$values" driverLabel)")"
        exit 1
    fi
    start_driver "$1" "$values" "$(start_value "$values" token)"
}

# The turns of the subagent until its parent's driver ends, the journal ends its run, or a turn fails:
# run_headless <driver> <chat folder> <model> <effort> [the driver's flags...]
run_headless() {
    local driver=$1 config=$2 model=$3 effort=$4 waiter session failure=''
    shift 4
    JOURNAL_DISPLAY_FOLDER="$config/display"
    export JOURNAL_DISPLAY_FOLDER
    mkdir -p "$JOURNAL_DISPLAY_FOLDER"
    pwd > "$config/folder"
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

# A subagent that is started again works on in the folder it was in, such as its own copy of the project.
prepare_subagent_folder() {
    local earlier
    earlier=$(cat "$(print_chats_folder)/$(start_value "$1" previousRun)/folder" 2> /dev/null)
    if [ -n "$earlier" ] && [ -d "$earlier" ]; then
        printf '%s\n' "$earlier"
        return 0
    fi
    prepare_chat_folder "$1"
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
