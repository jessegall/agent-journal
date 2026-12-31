# The seconds an agent that started for waiting work stays for more: longer than the journal takes to offer a line again.
IDLE_SECONDS=${JOURNAL_IDLE_SECONDS:-90}

# The seconds the program of a turn that is over gets to close by itself while a line waits.
TURN_END_SECONDS=${JOURNAL_TURN_END_SECONDS:-8}

# Runs the driver of a child agent on the user's machine without a window: one turn for each line the waiter hands
# over, as it hands a line to a terminal's display, all on one session.

# Starts every child that waits for this terminal's agent, each apart from this command, so it stays when this ends,
# and reports to the journal which it started. The journal gives one again when that word is lost; it starts once. One that
# was claimed but whose start is not known, as after a crash, is neither started again nor told to have started.
start_waiting_subagents() {
    local driver values session started
    driver=$(print_parent_of "$(print_parent_of "$PPID")")
    started="$JOURNAL_SERVER_FOLDER/subagents-started"
    mkdir -p "$started"
    # This command signs a child in with a login the journal holds; an older one starts it on the user's own.
    send_signed "${JOURNAL_TOKEN:-}" --fail --max-time 30 --data logins=1 "$1/hooks/journal/terminal-subagents" |
        jq -r '.subagents[] | .session, tojson' | while read -r session && read -r values; do
            if mkdir "$started/$session" 2> /dev/null; then
                start_apart "$driver" "$values" && : > "$started/$session/confirmed"
            fi
            # A plain file is the mark of an older journal command.
            [ ! -f "$started/$session" ] && [ ! -e "$started/$session/confirmed" ] || printf '%s\n' "$session"
        done | paste -sd, - | {
            read -r sessions || return 0
            send_signed "${JOURNAL_TOKEN:-}" --max-time 30 --request POST --data-urlencode "started=$sessions" \
                "$1/hooks/journal/terminal-subagents" > /dev/null
        }
}

# Forgets what each driver says of the session it runs in, by the driver's own script.
forget_driver_sessions() {
    local script
    for script in "$JOURNAL_BUNDLE"/lib/sessions/*.sh; do
        [ ! -f "$script" ] || . "$script"
    done
}

print_parent_of() {
    if [ -r "/proc/$1/status" ]; then
        sed -n 's/^PPid:[[:space:]]*//p' "/proc/$1/status"
    else
        ps -o ppid= -p "$1" | tr -d ' '
    fi
}

# The log of the starts keeps its last lines, as every start adds to it.
shorten_subagents_log() {
    local log=$JOURNAL_SERVER_FOLDER/subagents.log
    [ -f "$log" ] && [ "$(wc -l < "$log")" -gt 2000 ] || return 0
    tail -n 1000 "$log" > "$log.new" && mv "$log.new" "$log"
}

# The child gets nothing of the session it is started from: neither its key nor what its driver says of itself.
start_apart() (
    JOURNAL_PARENT_PID=$1
    export JOURNAL_PARENT_PID
    unset JOURNAL_SEGMENT JOURNAL_COMMANDS_FOLDER
    unset JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_DISPLAY_FOLDER JOURNAL_SESSION_FILE JOURNAL_CONTEXT_USAGE_READER \
        JOURNAL_MENU_FOLDER JOURNAL_MENU_OWNER JOURNAL_CONTEXT_WINDOW JOURNAL_MACHINE_RUN
    forget_driver_sessions
    shorten_subagents_log
    # A Mac has no setsid; its shell makes the process group itself.
    if command -v setsid > /dev/null 2>&1; then
        printf '%s' "$2" | setsid sh "$JOURNAL_BUNDLE/launcher.sh" subagent >> "$JOURNAL_SERVER_FOLDER/subagents.log" 2>&1 &
    else
        set -m
        printf '%s' "$2" | sh "$JOURNAL_BUNDLE/launcher.sh" subagent >> "$JOURNAL_SERVER_FOLDER/subagents.log" 2>&1 &
    fi
    note_subagent "$!"
)

# Keeps the program of a started agent with the chat that started it, so that chat stays for it: note_subagent <pid>
note_subagent() {
    [ -n "${JOURNAL_CHAT_FOLDER:-}" ] && [ -d "$JOURNAL_CHAT_FOLDER" ] || return 0
    mkdir -p "$JOURNAL_CHAT_FOLDER/subagents" && printf '%s\n' "$1" > "$JOURNAL_CHAT_FOLDER/subagents/$1"
}

# Reads the values its parent's terminal passes on, as JSON on the standard input, and starts the child with them.
start_subagent() {
    local values driver branch folder
    values=$(cat)
    load_start_values "$values"
    driver=$START_DRIVER
    JOURNAL_HEADLESS=yes
    export JOURNAL_HEADLESS
    # Both stay in this shell: without the unset, a name the environment has would be exported again.
    unset SUBAGENT_LOGIN_KEY SUBAGENT_LOGIN
    SUBAGENT_LOGIN_KEY=$START_LOGIN_KEY
    command -v "$driver" > /dev/null 2>&1 ||
        refuse_subagent "$values" "$(print_text launcher.program_missing driver "$START_DRIVER_LABEL")"
    branch=$START_BRANCH
    if folder=$(prepare_subagent_folder "$branch" "$START_START_BRANCH" 2>&1); then
        JOURNAL_PROJECT_ROOT=$folder
    else
        printf '%s\n' "$folder" >&2
        folder=$(printf '%s' "$folder" | tr '\n' ' ' | cut -c1-180)
        refuse_subagent "$values" "$(print_text launcher.copy_failed) $folder"
    fi
    start_driver "$1" "$values" "$START_TOKEN"
}

# Starts a headless driver in the project copy the connected machine already prepared for this run.
start_machine_agent() {
    local values driver
    values=$(cat)
    load_start_values "$values"
    driver=$START_DRIVER
    JOURNAL_HEADLESS=yes
    export JOURNAL_HEADLESS
    unset SUBAGENT_LOGIN_KEY SUBAGENT_LOGIN
    SUBAGENT_LOGIN_KEY=$START_LOGIN_KEY
    forget_driver_sessions
    SUBAGENT_DRIVER=$START_DRIVER_LABEL
    . "$JOURNAL_BUNDLE/lib/machine-process.sh"
    note_machine_process "$JOURNAL_MACHINE_RUN/launcher.pid" "$$" || exit 1
    [ ! -e "$JOURNAL_MACHINE_RUN/stop" ] || exit 1
    command -v "$driver" > /dev/null 2>&1 ||
        refuse_subagent "$values" "$(print_text launcher.program_missing driver "$START_DRIVER_LABEL")"
    start_driver "$1" "$values" "$START_TOKEN"
}

# Returns the committed branch of a machine run before its own token ends.
return_machine_branch() (
    local run=$1 origin project address branch bundle base head
    [ ! -f "$run/returned" ] || return 0
    . "$JOURNAL_BUNDLE/lib/private-paths.sh"
    . "$JOURNAL_BUNDLE/lib/branch-bundle.sh"
    . "$JOURNAL_BUNDLE/lib/bundle-parts.sh"
    origin=$(read_origin) || return 1
    project="$run/project.json"
    address=$(bundle_address "$origin" "$(jq -r '.projectId' "$project")" "$(jq -r '.returnId' "$project")") || return 1
    branch=$(jq -er '.branch | strings' "$project") || return 1
    base=$(jq -er '.commit | strings' "$project") || return 1
    head=$(bundle_git -C "$JOURNAL_PROJECT_ROOT" rev-parse --verify HEAD) || return 1
    [ "$base" != "$head" ] || return 0
    bundle="$run/return.bundle"

    [ -f "$bundle" ] || pack_branch_bundle "$JOURNAL_PROJECT_ROOT" "$head" "$branch" "$bundle" \
        "$(cat "$JOURNAL_BUNDLE/private-files")" "$base" > /dev/null || return 1
    upload_bundle "$JOURNAL_TOKEN" "$address" "$bundle" && : > "$run/returned"
)

# Uploads the branch and loose work after a turn reaches its end.
return_machine_snapshot() (
    local run=$1 origin offer address branch project bundle known work
    . "$JOURNAL_BUNDLE/lib/private-paths.sh"
    . "$JOURNAL_BUNDLE/lib/branch-bundle.sh"
    . "$JOURNAL_BUNDLE/lib/bundle-parts.sh"
    . "$JOURNAL_BUNDLE/lib/private-bundle.sh"
    origin=$(read_origin) || return 1
    work=$(mktemp -d "$run/snapshot.XXXXXX") || return 1
    trap 'rm -rf -- "$work"' 0
    offer="$work/offer.json"
    send_signed "$JOURNAL_TOKEN" --fail --max-time 12 --data '' \
        --output "$offer" "$origin/machines/snapshots" || return 1
    project=$(jq -er '.projectId' "$offer") || return 1
    bundle=$(jq -er '.bundleId' "$offer") || return 1
    branch=$(jq -er '.branch | strings' "$offer") || return 1
    known=$(jq -r '.knownCommit // ""' "$offer")
    address=$(bundle_address "$origin" "$project" "$bundle") || return 1
    pack_branch_snapshot "$JOURNAL_PROJECT_ROOT" "$branch" "$work/snapshot.bundle" \
        "$(cat "$JOURNAL_BUNDLE/private-files")" "$known" > /dev/null || return 1
    upload_bundle "$JOURNAL_TOKEN" "$address" "$work/snapshot.bundle" || return 1
    return_snapshot_extras "$origin" "$project" "$offer" "$work"
)

return_snapshot_extras() {
    local origin=$1 project=$2 offer=$3 work=$4 bundle paths address
    bundle=$(jq -er '.extras.bundleId | strings' "$offer") || return 0
    paths=$(jq -er '.extras.paths[]' "$offer") || return 1
    address=$(bundle_address "$origin" "$project" "$bundle") || return 1
    pack_private_files "$JOURNAL_PROJECT_ROOT" "$paths" "$work/extras.bundle" || return 1
    upload_bundle "$JOURNAL_TOKEN" "$address" "$work/extras.bundle"
}

snapshot_before_move() {
    local run=${JOURNAL_MACHINE_RUN:-} asked now
    [ -n "$run" ] && [ -f "$run/snapshot-requested" ] && [ ! -f "$run/move-snapshot-sent" ] || return 0
    now=$(date +%s)
    asked=$(cat "$run/move-snapshot-at" 2> /dev/null) || asked=0
    [ "$((now - asked))" -ge 10 ] || return 0
    printf '%s\n' "$now" > "$run/move-snapshot-at"
    if return_machine_snapshot "$run"; then
        : > "$run/move-snapshot-sent"
    fi
}

# Ends the child before its first turn, with the reason for its parent: refuse_subagent <values> <reason>
refuse_subagent() {
    JOURNAL_TOKEN=$(start_value "$1" token)
    JOURNAL_ORIGIN_FILE="$JOURNAL_SERVER_FOLDER/origin"
    printf '%s\n' "$2" >&2
    end_chat_run "" "$2"
    exit 1
}

# The turns of the child until its parent's driver ends, the journal ends its run, or a turn fails:
# run_headless <driver> <chat folder> <model> <effort> [the driver's flags...]
run_headless() {
    local driver=$1 config=$2 model=$3 effort=$4 waiter='' session wake failure='' idle_until='' idle=''
    shift 4
    # Marks a run without a window, whose program a terminal that takes over looks for.
    : > "$config/headless"
    JOURNAL_DISPLAY_FOLDER="$config/display"
    export JOURNAL_DISPLAY_FOLDER
    mkdir -p "$JOURNAL_DISPLAY_FOLDER"
    session=$(cat "$config/resumed" 2> /dev/null)
    # Open for reading and writing at once, so neither side waits for the other and no line is lost before it is read.
    wake="$JOURNAL_DISPLAY_FOLDER/wake"
    [ -p "$wake" ] || failure=$(mkfifo "$wake" 2>&1)
    if [ -z "$failure" ]; then
        # Not 3, which carries the login of a turn.
        exec 7<> "$wake"
        keep_waiter "$driver" "$config" "$$" > /dev/null 2>&1 &
        waiter=$!
    fi
    while [ -z "$failure" ] && is_subagent_wanted "$config" && [ ! -e "$config/leaving" ]; do
        # One that started for waiting work alone ends once no more work came for a while.
        if [ -n "${JOURNAL_ENDS_WHEN_IDLE:-}" ] && [ -z "$idle_until" ]; then
            idle_until=$(($(date +%s) + IDLE_SECONDS))
            { sleep "$IDLE_SECONDS"; printf '\n' >&7; } > /dev/null 2>&1 &
            idle=$!
        fi
        snapshot_before_move
        if [ -n "${JOURNAL_MACHINE_RUN:-}" ] && [ -f "$JOURNAL_MACHINE_RUN/snapshot-requested" ]; then
            read -r _ <&7 || :
        elif [ -s "$JOURNAL_DISPLAY_FOLDER/wake-line" ]; then
            mv "$JOURNAL_DISPLAY_FOLDER/wake-line" "$config/prompt"
            await_journal "$config"
            pull_turn_settings "$config"
            model=${TURN_MODEL:-$model}
            effort=${TURN_EFFORT:-$effort}
            if pull_turn_login; then
                keep_turn_account "$config"
                run_patient_turn "$config" "$model" "$effort" "$session" "$@" || failure=$(read_turn_failure "$config")
                session=$HEADLESS_SESSION
                printf '%s\n' "$session" > "$config/session"
                if [ -n "${JOURNAL_MACHINE_RUN:-}" ]; then
                    return_machine_branch "$JOURNAL_MACHINE_RUN" || :
                    return_machine_snapshot "$JOURNAL_MACHINE_RUN" || :
                fi
            else
                failure=$(read_login_refusal)
            fi
            SUBAGENT_LOGIN=
            [ -z "$idle" ] || kill "$idle" 2> /dev/null
            idle_until=
        elif [ -n "$idle_until" ] && [ "$(date +%s)" -ge "$idle_until" ]; then
            is_waited_on "$config" || break
            idle_until=
        else
            read -r _ <&7 || :
        fi
    done
    [ -z "$idle" ] || kill "$idle" 2> /dev/null
    [ -z "$waiter" ] || kill "$waiter" 2> /dev/null
    rm -f -- "$config/disconnected" "$wake"
    HEADLESS_FAILURE=$failure
}

# Whether a process of the chat still runs or an agent it started still works: is_waited_on <chat folder>
is_waited_on() {
    local file pid
    for file in "$1"/processes/*.log.pid "$1"/subagents/*; do
        [ -f "$file" ] || continue
        { read -r pid < "$file"; } 2> /dev/null || continue
        ! kill -0 "$pid" 2> /dev/null || return 0
    done
    return 1
}

# Runs the waiter and writes a line when it ends, however it ends; it starts again while the agent is still wanted.
#   keep_waiter <driver> <chat folder> <id of the shell that waits>
keep_waiter() {
    local child=''
    trap 'kill "$child" 2> /dev/null; exit 0' TERM
    while :; do
        sh "$JOURNAL_BUNDLE/wait-for-work.sh" "$1" "$2" "$JOURNAL_PROJECT_ROOT" "$3" 7>&- &
        child=$!
        wait "$child"
        printf '\n' >&7
        is_subagent_wanted "$2" && kill -0 "$3" 2> /dev/null || return 0
        sleep 30 7>&- &
        child=$!
        wait "$child"
    done
}

# Whether its parent's driver still runs and the journal still knows its run.
is_subagent_wanted() {
    [ -d "$1" ] && [ ! -e "$1/disconnected" ] || return 1
    [ -z "${JOURNAL_MACHINE_RUN:-}" ] || [ ! -e "$JOURNAL_MACHINE_RUN/stop" ] || return 1
    [ -z "${JOURNAL_PARENT_PID:-}" ] || kill -0 "$JOURNAL_PARENT_PID" 2> /dev/null
}

# Waits until the journal answers, for ten minutes at most: a driver that finds it away as it starts, such as during an
# update, goes the whole turn without the tools of the journal. await_journal <chat folder>
await_journal() {
    local origin end
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE")
    end=$(($(date +%s) + 600))
    until is_journal_reachable "$origin" || ! is_subagent_wanted "$1" || [ "$(date +%s)" -ge "$end" ]; do
        sleep 1
    done
}

# Keeps the login of the child's account for one turn in SUBAGENT_LOGIN, as the journal gives it; blank for the user's
# own. It asks with the run's token and the key only this shell has, and writes neither down. Fails without a login.
pull_turn_login() {
    SUBAGENT_LOGIN=
    [ -n "${SUBAGENT_LOGIN_KEY:-}" ] || return 0
    SUBAGENT_LOGIN=$(printf 'data-urlencode = "key=%s"\n' "$SUBAGENT_LOGIN_KEY" |
        send_signed_lines "$JOURNAL_TOKEN" --fail --max-time 20 --retry 5 --retry-delay 2 --retry-connrefused \
        "$(head -n 1 "$JOURNAL_ORIGIN_FILE")/terminal/sessions/login") || return 1
    [ -z "$SUBAGENT_LOGIN" ] || [ -n "$(print_login_value token)" ]
}

# Asks the journal what this turn runs on, which the user may have changed since the last one: the model and the effort in
# TURN_MODEL and TURN_EFFORT with the models to go on with in START_OTHER_MODELS, and in JOURNAL_CONTEXT_WINDOW after how
# many tokens it compacts, the size of its parent; blank when the driver chooses. The driver is started with that size and
# its hooks name it to the journal. Without an answer the last ones stay: pull_turn_settings <chat folder>
pull_turn_settings() {
    local window line end
    window=$(send_signed "$JOURNAL_TOKEN" --fail --max-time 20 --retry 5 --retry-delay 2 --retry-connrefused \
        --dump-header "$1/turn-settings" --request POST \
        "$(head -n 1 "$JOURNAL_ORIGIN_FILE")/terminal/sessions/context-window") || return 0
    JOURNAL_CONTEXT_WINDOW=$window
    export JOURNAL_CONTEXT_WINDOW
    [ -f "$1/turn-settings" ] || return 0
    end=$(printf '\r')
    while IFS= read -r line; do
        case $line in
            [Jj]ournal-[Tt]urn-[Cc]hoice:*)
                line=${line%"$end"}
                read -r _ TURN_MODEL TURN_EFFORT START_OTHER_MODELS << CHOICE
$line
CHOICE
                ;;
        esac
    done < "$1/turn-settings"
}

# One value of the login of this turn, or nothing: print_login_value <token|refusal>
print_login_value() {
    printf '%s' "${SUBAGENT_LOGIN:-}" | jq -r --arg name "$1" '.[$name] // ""' 2> /dev/null
}

# Why the child has no login to work with, in the words of the journal.
read_login_refusal() {
    local refusal
    refusal=$(print_login_value refusal)
    printf '%s' "${refusal:-$(print_text launcher.login_unsent)}"
}

# One turn in a process group of its own, so a stop ends all it started; fails when the driver did, but not for a stop.
run_headless_turn() {
    local config=$1 turn status born
    rm -f -- "$JOURNAL_DISPLAY_FOLDER/interrupt" "$config/turn-stopped"
    # A Mac has no setsid; its shell makes the group itself, which one on Linux does only in a terminal.
    command -v setsid > /dev/null 2>&1 || set -m
    : > "$config/turn.jsonl"
    run_turn "$@" < "$config/prompt" > "$config/turn.jsonl" 2> "$config/turn.errors" 7>&- &
    turn=$!
    HEADLESS_TURN=$turn
    set +m
    born=$(print_born "$turn")
    printf '%s %s\n' "$turn" "$born" > "$config/turn-group"
    watch_headless_turn "$config" "$turn" "$$" > /dev/null 2>&1 &
    HEADLESS_WATCH=$!
    follow_provider "$config"
    wait "$turn" 2> /dev/null
    status=$?
    # A signal this shell passes over ends the wait, not the turn.
    while kill -0 "$turn" 2> /dev/null; do
        wait "$turn" 2> /dev/null
        status=$?
    done
    HEADLESS_TURN=
    leave_provider
    rm -f -- "$config/turn-group"
    # The watch ends by itself, so a stop it is busy with is finished first.
    printf '\n' >&7
    wait "$HEADLESS_WATCH" 2> /dev/null
    HEADLESS_WATCH=
    keep_turn_usage "$config" "$turn-$born"
    [ "$status" -eq 0 ] || [ -e "$config/turn-stopped" ] || ! is_subagent_wanted "$config"
}

# Keeps the id of the account the login of this turn came from, for what it reports of its use; nothing for the user's
# own login: keep_turn_account <chat folder>
keep_turn_account() {
    local account=
    [ -z "${SUBAGENT_LOGIN:-}" ] || account=$(print_login_value account)
    printf '%s\n' "$account" > "$1/turn-account"
}

# Keeps what the stream of a turn that ended says of the account's use, until a request takes it along. The journal reads
# the lines; here only its newest limit line and its end line are picked: keep_turn_usage <chat folder> <mark>
keep_turn_usage() {
    [ -f "$1/turn.jsonl" ] || return 0
    # Claude may name the type of its end line anywhere in it.
    grep -E '^\{"(type":"(rate_limit_event|result|turn\.completed)"|([^t]|t[^y])[a-z_]*":.*"type":"result")' \
        "$1/turn.jsonl" | {
        local line limit='' end=''
        while IFS= read -r line; do
            case $line in
                '{"type":"rate_limit_event"'*) limit=$line ;;
                *) end=$line ;;
            esac
        done
        [ -n "$limit$end" ] || return 0
        mkdir -p "$1/turn-usage" && print_usage_turn "$1" "$2" "$limit" "$end" > "$1/turn-usage/$2"
    }
}

# One turn of a report: print_usage_turn <chat folder> <mark> <line>...
print_usage_turn() {
    local folder=$1 line account=
    printf 'turn %s\n' "$2"
    { read -r account < "$folder/turn-account"; } 2> /dev/null || :
    [ -z "$account" ] || printf 'account %s\n' "$account"
    shift 2
    for line in "$@"; do
        [ -z "$line" ] || printf '%s\n' "$line"
    done
}

# Puts what the journal did not get yet in usage.sending: the turns that ended, and the newest limit line of the turn that
# runs once it changed: gather_usage <chat folder>
gather_usage() {
    local file line newest='' sent=''
    for file in "$1"/turn-usage/*; do
        [ -f "$file" ] || continue
        cat "$file" >> "$1/usage.sending" && rm -f -- "$file"
    done
    [ -f "$1/turn-group" ] && [ -f "$1/turn.jsonl" ] || return 0
    while IFS= read -r line; do
        newest=$line
    done << LINES
$(grep '^{"type":"rate_limit_event"' "$1/turn.jsonl")
LINES
    { read -r sent < "$1/limit-sent"; } 2> /dev/null || :
    [ -n "$newest" ] && [ "$newest" != "$sent" ] || return 0
    print_usage_turn "$1" running "$newest" >> "$1/usage.sending"
    printf '%s\n' "$newest" > "$1/limit-sent"
}

# Stops the turn once it is interrupted, its provider lets it wait too long or the agent is no longer wanted. It starts
# no program while it waits: a line in the pipe comes with each of them, and with the end of the turn.
#   watch_headless_turn <chat folder> <id of the turn> <id of the launcher>
watch_headless_turn() {
    local line=
    while kill -0 "$2" 2> /dev/null && kill -0 "$3" 2> /dev/null; do
        if [ -e "$JOURNAL_DISPLAY_FOLDER/interrupt" ] || ! is_subagent_wanted "$1"; then
            rm -f -- "$JOURNAL_DISPLAY_FOLDER/interrupt"
            # Not with `:`, whose failure ends the shell when the folder of the chat is gone.
            printf '' > "$1/turn-stopped"
            stop_headless_turn "$2"
        fi
        [ -z "$line" ] || judge_turn_line "$1" "$2" "$line"
        if is_subagent_wanted "$1"; then
            IFS= read -r line <&7 || return 0
        else
            sleep 1 7>&-
        fi
    done
}

# Asks the turn to end with all it started: stop_headless_turn <id of the turn>
stop_headless_turn() {
    if [ -n "${JOURNAL_MACHINE_RUN:-}" ]; then
        sh -c '. "$1" && end_tree "$2"' - "$JOURNAL_BUNDLE/lib/end-programs.sh" "$1" 7>&-
    else
        kill -s TERM -- "-$1" 2> /dev/null
    fi
}

# Ends the program of a turn that is over, with what it left running, so the agent can take the line that waits. That is
# no failure of the agent: end_open_turn <chat folder>
end_open_turn() {
    local turn
    is_turn_left_open "$1" && read -r turn _ < "$1/turn-group" || return 0
    printf '' > "$1/turn-stopped"
    stop_headless_turn "$turn"
}

# Whether the program of a turn that is over stays, as Claude does while a command it moved to the background runs.
# Until it ends, the launcher starts no turn. One that left nothing running only closes, which gets TURN_END_SECONDS. The
# wake file of the driver reads the lines: is_turn_left_open <chat folder>
is_turn_left_open() {
    local line turn since='' over='' TURN_STATE='' TURN_LEFT=no
    is_turn_alive "$1" && read -r turn < "$1/turn-group" || return 1
    while IFS= read -r line; do
        [ -z "$line" ] || judge_turn_state "$line"
    done << LINES
$(grep -oE "$TURN_LINES" "$1/turn.jsonl" 2> /dev/null)
LINES
    [ "$TURN_STATE" = over ] || return 1
    [ "$TURN_LEFT" != yes ] || return 0
    { read -r since over < "$1/turn-over"; } 2> /dev/null || :
    if [ "$over" != "$turn" ]; then
        printf '%s %s\n' "$(date +%s)" "$turn" > "$1/turn-over"
        return 1
    fi
    [ $(($(date +%s) - since)) -ge "$TURN_END_SECONDS" ]
}

# Ends the turn that runs with all it started, for a launcher that is stopped itself: its driver stands in a process group
# of its own and would go on.
end_headless_turn() {
    [ -n "${HEADLESS_TURN:-}" ] || return 0
    sh -c '. "$1" && end_tree "$2"' - "$JOURNAL_BUNDLE/lib/end-programs.sh" "$HEADLESS_TURN"
    HEADLESS_TURN=
    [ -z "${FOLLOW_READER:-}" ] || leave_provider
    [ -z "${HEADLESS_WATCH:-}" ] || kill "$HEADLESS_WATCH" 2> /dev/null
    HEADLESS_WATCH=
}

# Runs the driver in the place of this shell, as the first of a new process group. It keeps the ordinary place among the
# programs of the user, as its hooks inherit it and every tool waits for them; what is heavy runs as a process, which
# gives way: run_in_new_group <command...>
run_in_new_group() {
    # A look at the state of a project then never holds the index the user's editor needs.
    export GIT_OPTIONAL_LOCKS=0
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

# Why the driver ended its turn with an error, in its own words, or in those of the journal when the login it gave was
# refused or nobody is signed in on a connected machine.
read_turn_failure() {
    local reason
    if [ -n "${SUBAGENT_LOGIN:-}" ] && is_login_refused "$1"; then
        read_login_refusal
        return 0
    fi
    if [ -n "${JOURNAL_MACHINE_RUN:-}" ] && [ -z "${SUBAGENT_LOGIN:-}" ] && is_signed_out "$1"; then
        print_text launcher.signed_out_there driver "${SUBAGENT_DRIVER:-}" machine "${JOURNAL_MACHINE_NAME:-}"
        return 0
    fi
    reason=$(tail -n 100 "$1/turn.jsonl" 2> /dev/null | jq -rR 'fromjson? | objects
        | if .type == "result" and .is_error then .result
          elif .type == "turn.failed" then .error.message
          elif .type == "error" then .message
          else empty end | strings' | tail -n 1)
    [ -n "$reason" ] || reason=$(grep . "$1/turn.errors" 2> /dev/null | tail -n 1)
    printf '%s' "${reason:-$(print_text launcher.turn_failed)}" | cut -c1-1000
}

# The folder the child works in: its parent's when it has no branch, or a copy of the project of its own, which stays
# as it is between two runs. Only the check of every minute takes it away, once the child is dismissed or deleted.
#   prepare_subagent_folder <branch> <branch its parent works on>
prepare_subagent_folder() {
    local branch=$1 copy staging failure first
    if [ -z "$branch" ]; then
        printf '%s\n' "$JOURNAL_PROJECT_ROOT"
        return 0
    fi
    copy=$(print_subagent_copy "$branch")
    staging="$copy.preparing"
    if [ -e "$staging" ]; then
        git -C "$JOURNAL_PROJECT_ROOT" worktree remove --force "$staging" 2> /dev/null ||
            rm -rf -- "$staging" || return 1
    fi
    if [ -e "$copy" ] && ! is_complete_copy "$copy"; then
        printf '%s\n' 'Cannot start: the folder is not a complete separate copy.' >&2
        return 1
    fi
    if [ ! -d "$copy" ]; then
        mkdir -p "$(dirname "$copy")" || return 1
        failure=$(make_subagent_copy "$branch" "$staging" "${2:-}" 2>&1) || {
            first=$failure
            git -C "$JOURNAL_PROJECT_ROOT" worktree remove --force "$staging" 2> /dev/null ||
                rm -rf -- "$staging" || return 1
            failure=$(make_subagent_copy "$branch" "$staging" "${2:-}" --force 2>&1) || {
                printf '%s\n%s\n' "$first" "$failure" >&2
                return 1
            }
        }
        # A copy of this agent whose folder was removed by hand is still known, and nothing moves to where one is known.
        git -C "$JOURNAL_PROJECT_ROOT" worktree remove --force "$copy" 2> /dev/null || :
        git -C "$JOURNAL_PROJECT_ROOT" worktree move "$staging" "$copy" || return 1
        # One that starts again had a copy before, so this one holds nothing that was set up in it.
        [ -z "${START_PREVIOUS_RUN:-}" ] || tell_copy_remade > /dev/null 2>&1
    fi
    printf '%s\n' "$copy"
}

# Whether the existing folder is a worktree with all files of its index and commit.
is_complete_copy() {
    local root actual missing removed
    [ -f "$1/.git" ] || return 1
    root=$(git -C "$1" rev-parse --show-toplevel 2> /dev/null) || return 1
    actual=$(cd "$1" && pwd -P) || return 1
    [ "$root" = "$actual" ] || return 1
    missing=$(git -C "$1" ls-files --deleted) || return 1
    removed=$(git -C "$1" diff --cached --name-only --diff-filter=D HEAD) || return 1
    [ -z "$missing" ] && [ -z "$removed" ]
}

print_subagent_copy() {
    printf '%s/%s/%s\n' \
        "$COPIES" "$(printf '%s' "$1" | tr / -)" "$(basename "$JOURNAL_PROJECT_ROOT")"
}

# The copy on the branch of its earlier work, or on a new one from the branch its parent or the project folder is on.
# Another agent may be making its own now, so a missing one is only forgotten after a while, unless with --force.
#   make_subagent_copy <branch> <folder> <branch its parent works on> [--force]
make_subagent_copy() {
    local start=$3
    git -C "$JOURNAL_PROJECT_ROOT" worktree prune --expire 10.minutes.ago
    if git -C "$JOURNAL_PROJECT_ROOT" show-ref --verify --quiet "refs/heads/$1"; then
        add_project_copy "$JOURNAL_PROJECT_ROOT" "$2" "$1" ${4:-} || return 1
    else
        { [ -n "$start" ] && git -C "$JOURNAL_PROJECT_ROOT" show-ref --verify --quiet "refs/heads/$start"; } ||
            start=$(git -C "$JOURNAL_PROJECT_ROOT" symbolic-ref --quiet --short HEAD) || start=
        [ -z "$start" ] || git -C "$JOURNAL_PROJECT_ROOT" config "branch.$1.journalBase" "$start"
        add_project_copy "$JOURNAL_PROJECT_ROOT" "$2" "${start:-HEAD}" -b "$1" || return 1
    fi
    copy_terminal_guides "$JOURNAL_PROJECT_ROOT" "$2" || return 1
    add_extra_files "$2"
}

# Notifies the journal that the child's copy was made anew, so it is set up once more; a journal that does not answer
# holds up no start.
tell_copy_remade() {
    send_signed "$START_TOKEN" --fail --max-time 20 --retry 5 --retry-delay 2 --retry-connrefused --request POST \
        "$(head -n 1 "$JOURNAL_SERVER_FOLDER/origin")/terminal/sessions/copy" || :
}

# Copies the extra files the project names into the new copy, when it names any: add_extra_files <copy>
add_extra_files() {
    [ -n "${START_EXTRA_FILES:-}" ] || return 0
    . "$JOURNAL_BUNDLE/lib/extra-files.sh"
    copy_extra_files "$JOURNAL_PROJECT_ROOT" "$1" "$START_EXTRA_FILES"
}

# Copies the ignored instructions and skills declared by the drivers in this terminal bundle.
copy_terminal_guides() {
    copy_agent_guides "$1" "$2" "$(read_project_guides)" terminal
}

# The guide rules shipped with the installed drivers.
read_project_guides() {
    cat "$JOURNAL_BUNDLE"/lib/project-guides/*.txt
}

# Ends the commands beside the chat and records the ids whose processes are gone; fails when one still runs.
#   end_left_processes <chat folder>
end_left_processes() {
    local file process stopped='' left=0
    # One whose command did not start yet finds the stop and never runs.
    for file in "$1"/processes/*.log.runner; do
        [ ! -f "$file" ] || : > "${file%.runner}.stop"
    done
    for file in "$1"/processes/*.log.pid; do
        [ -f "$file" ] || continue
        # Beside this script, as reading the other would give this one its names.
        if sh -c '. "$1" && end_tree "$2" && ! kill -0 "$2" 2> /dev/null' \
            - "$JOURNAL_BUNDLE/lib/end-programs.sh" "$(cat "$file")"; then
            process=${file##*/}
            stopped="$stopped,${process%.log.pid}"
        else
            left=1
        fi
    done
    [ -z "$stopped" ] || printf '%s\n' "${stopped#,}" > "$1/stopped-processes"
    return "$left"
}

# It goes on in the session of its last run, whose files are linked into its new chat folder.
copy_subagent_session() {
    local config=$1 previous kept
    case "$2" in '' | *[!0-9A-Za-z]*) return 0 ;; esac
    previous="$(print_chats_folder)/$2"
    # A run in a terminal may name no session, so its driver says which one it was in.
    [ -s "$previous/session" ] || { copy_previous_session "$config" "$2"; return 0; }
    for kept in projects sessions; do
        [ ! -d "$previous/$kept" ] || link_files "$previous/$kept" "$config/$kept" || return 0
    done
    cp "$previous/session" "$config/resumed"
    ! command -v carry_session_folder > /dev/null || carry_session_folder "$config" "$previous" || :
}
