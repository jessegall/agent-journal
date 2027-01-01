# Has the turns of an agent without a window go on when the provider has no room: the same model is tried again within
# seconds, and then the other models of the account. What a refusal looks like in the stream, the driver's file says.

# How long a driver may be silent after a refusal, in seconds; a longer wait is one it chose for itself.
REFUSED_SECONDS=10

# How long a refusal may stand without an answer before the chat says that the model has no room, in seconds.
BUSY_TOLD_SECONDS=5

# How long the model of the agent is tried, and how long is waited once no model answered, in seconds.
BUSY_SECONDS=30

# Runs the turn until the provider answered it, and leaves the session it ended in in HEADLESS_SESSION. Fails when the
# driver failed on something else, or when no model answered in two rounds: run_patient_turn <chat folder> <model> <effort> <session> [the driver's flags...]
run_patient_turn() {
    local config=$1 model=$2 effort=$3 own=$2 others=${START_OTHER_MODELS:-} since now rounds=0
    HEADLESS_SESSION=$4 HEADLESS_NO_ROOM=
    shift 4
    since=$(date +%s)
    rm -f -- "$config/busy-told"
    while :; do
        rm -f -- "$config/turn-late"
        HEADLESS_MODEL=$model
        if run_headless_turn "$config" "$model" "$effort" "$HEADLESS_SESSION" "$@" &&
            { [ -e "$config/turn-stopped" ] || [ ! -e "$config/turn-late" ]; }; then
            HEADLESS_SESSION=$(read_turn_session "$config" "$HEADLESS_SESSION")
            return 0
        fi
        if ! is_turn_refused "$config"; then
            HEADLESS_SESSION=$(read_turn_session "$config" "$HEADLESS_SESSION")
            return 1
        fi
        now=$(date +%s)
        if has_turn_worked "$config"; then
            # What it did stands in its session, so it goes on there and nothing is done twice.
            HEADLESS_SESSION=$(read_turn_session "$config" "$HEADLESS_SESSION")
            print_text launcher.turn_goes_on > "$config/prompt"
            since=$now rounds=0
            tell_same_model "$config"
            rm -f -- "$config/busy-told"
            pause_turn "$config" 2 || return 0
        elif [ "$model" = "$own" ] && [ "$((now - since))" -lt "$BUSY_SECONDS" ]; then
            tell_same_model "$config"
            pause_turn "$config" 2 || return 0
        elif [ -n "$others" ]; then
            tell_busy_turn "$model" "${others%%,*}"
            model=${others%%,*}
            case $others in *,*) others=${others#*,} ;; *) others= ;; esac
        else
            rounds=$((rounds + 1))
            if [ "$rounds" -ge 2 ]; then
                # The journal then says when it starts the agent again.
                HEADLESS_NO_ROOM=yes
                return 1
            fi
            tell_busy_turn "$model" "$model"
            pause_turn "$config" "$BUSY_SECONDS" || return 0
            model=$own
            others=${START_OTHER_MODELS:-}
            since=$(date +%s)
        fi
    done
}

# Has the chat say that the model of this turn is tried again: one line for all tries until the turn did something.
#   tell_same_model <chat folder>
tell_same_model() {
    [ ! -e "$1/busy-told" ] || return 0
    printf '' > "$1/busy-told"
    tell_busy_turn "$HEADLESS_MODEL" "$HEADLESS_MODEL"
}

# Has the chat of the agent say with which model the turn goes on. The turn never waits for the answer, and goes on
# without it: tell_busy_turn <model> <next model>
tell_busy_turn() {
    local origin
    { read -r origin < "$JOURNAL_ORIGIN_FILE"; } 2> /dev/null || return 0
    send_signed "$JOURNAL_TOKEN" --fail --max-time 10 --data-urlencode "model=$1" --data-urlencode "next=$2" \
        --output /dev/null "$origin/terminal/sessions/busy-turn" > /dev/null 2>&1 7>&- &
}

# Waits before the next try; fails when the turn is interrupted or the agent no longer wanted:
# pause_turn <chat folder> <seconds>
pause_turn() {
    local line=
    { sleep "$2"; printf 'pause over\n' >&7; } > /dev/null 2>&1 &
    while [ "$line" != 'pause over' ]; do
        is_subagent_wanted "$1" || return 1
        if [ -e "$JOURNAL_DISPLAY_FOLDER/interrupt" ]; then
            rm -f -- "$JOURNAL_DISPLAY_FOLDER/interrupt"
            return 1
        fi
        IFS= read -r line <&7 || return 1
    done
}

# Whether the provider refused the turn, by the last line of the stream about it: is_turn_refused <chat folder>
is_turn_refused() {
    local line
    [ ! -e "$1/turn-late" ] || return 0
    [ -n "${PROVIDER_LINES:-}" ] || return 1
    line=$(print_newest_turn "$1" | grep -oE "$PROVIDER_LINES" | tail -n 1)
    judge_provider_line "$line"
    [ "$LINE_SAYS" = refused ]
}

# Whether the turn wrote something or used a tool: has_turn_worked <chat folder>
has_turn_worked() {
    local line
    print_newest_turn "$1" | grep -oE "$PROVIDER_LINES" | {
        while IFS= read -r line; do
            judge_provider_line "$line"
            [ "$LINE_SAYS" != worked ] || exit 0
        done
        exit 1
    }
}

# Passes what the stream of the turn says of the provider on to the watch of the turn, as it comes, and for a program
# that takes messages what it says of its turns. Both programs wait for the file and the pipe, and start nothing:
# follow_provider <chat folder>
follow_provider() {
    local lines="$JOURNAL_DISPLAY_FOLDER/provider" picked="${PROVIDER_LINES:-}"
    FOLLOW_READER= FOLLOW_PICKER=
    [ "${HEADLESS_INPUT:-}" != yes ] || picked="${picked:+$picked|}$TURN_LINES"
    [ -n "$picked" ] || return 0
    [ -p "$lines" ] || mkfifo "$lines" || return 0
    # Open for reading and writing at once, so neither side waits for the other.
    exec 8<> "$lines"
    tail -n +1 -f "$1/turn.jsonl" >&8 2> /dev/null 7>&- 8>&- &
    FOLLOW_READER=$!
    grep --line-buffered -oE "$picked" <&8 >&7 2> /dev/null 7>&- 8>&- &
    FOLLOW_PICKER=$!
    exec 8>&-
}

# Ends what follow_provider started.
leave_provider() {
    [ -n "${FOLLOW_READER:-}" ] || return 0
    kill "$FOLLOW_READER" "$FOLLOW_PICKER" 2> /dev/null
    wait "$FOLLOW_READER" "$FOLLOW_PICKER" 2> /dev/null
    FOLLOW_READER= FOLLOW_PICKER=
}

# Ends a turn whose provider refused it and answered nothing since. REFUSALS counts the lines about the provider, so only
# the time after the last one counts, and FIRST_REFUSAL is the first one since the turn did something:
#   judge_turn_line <chat folder> <id of the turn> <line>
judge_turn_line() {
    case $3 in
        "late $2 ${REFUSALS:-0}")
            printf '' > "$1/turn-late"
            stop_headless_turn "$2"
            ;;
        "busy $2 ${FIRST_REFUSAL:-none}") tell_same_model "$1" ;;
        '{'*)
            judge_provider_line "$3"
            [ -n "$LINE_SAYS" ] || return 0
            REFUSALS=$((${REFUSALS:-0} + 1))
            if [ "$LINE_SAYS" != refused ]; then
                FIRST_REFUSAL=
                return 0
            fi
            { sleep "$REFUSED_SECONDS"; printf 'late %s %s\n' "$2" "$REFUSALS" >&7; } > /dev/null 2>&1 &
            [ -z "${FIRST_REFUSAL:-}" ] || return 0
            FIRST_REFUSAL=$REFUSALS
            { sleep "$BUSY_TOLD_SECONDS"; printf 'busy %s %s\n' "$2" "$FIRST_REFUSAL" >&7; } > /dev/null 2>&1 &
            ;;
    esac
}
