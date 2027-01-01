#!/bin/sh
# Lets a subagent rest in run_headless: resting-subagent.sh <folder> <root of the repository> <mode>
# "counts" writes how many programs it started while at rest, for REST_SECONDS seconds, beside a waiter that says
# nothing, and "works" how many during a turn, which it then stops. "lives" runs it beside the waiter of the bundle: the
# journal gets a message, and then the parent ends. "outlives" ends the parent during a turn, beside a process of the
# agent that still runs, and writes what goes on. "stays" is as "lives", with a first turn that prints what FIRST_TURN
# holds and whose program then stays, as one with a command in the background does. "takes" runs the driver of Claude with
# a mock that takes its prompts on its input: CASE "message" leaves a command running, "effort" has the user choose
# another effort before the message, "quiet" sends it once the input is closed, "ends" leaves nothing running, "lingers"
# stays although nothing is left, and "crashes" ends in the middle of its turn. As the real one on a Mac, the mock never
# sees the end of a named pipe.
set -u

folder=$1
root=$2
JOURNAL_BUNDLE="$folder/bundle"
JOURNAL_SERVER_FOLDER="$folder/server"
JOURNAL_PROJECT_ROOT="$folder/project"
config="$folder/server/chats/run2"
export JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT
mkdir -p "$JOURNAL_BUNDLE/lib" "$folder/shims" "$config" "$JOURNAL_PROJECT_ROOT"
JOURNAL_HEADLESS=yes
JOURNAL_ORIGIN_FILE="$folder/origin"
JOURNAL_TOKEN=token-of-the-run
export JOURNAL_HEADLESS JOURNAL_ORIGIN_FILE JOURNAL_TOKEN

print_text() { printf '%s' "$1"; }
. "$root/domain/Terminals/resources/terminal/lib/busy-provider.sh"
. "$root/domain/Terminals/resources/terminal/lib/headless.sh"
is_journal_reachable() { return 0; }
pull_turn_settings() { :; }
if [ "$3" = works ]; then
    run_turn() { run_in_new_group tail -f /dev/null; }
    # The turn is followed as that of a driver is, which starts one more program.
    PROVIDER_LINES='^refused'
elif [ "$3" = stays ]; then
    . "$root/domain/Terminals/resources/terminal/lib/running-chats.sh"
    run_turn() {
        printf '%s\n' "$(cat)" >> "$1/turns"
        [ "$(grep -c . "$1/turns")" -eq 1 ] || return 0
        printf '%s\n' "$FIRST_TURN"
        run_in_new_group tail -f /dev/null
    }
elif [ "$3" = takes ]; then
    . "$root/domain/Terminals/resources/terminal/lib/running-chats.sh"
    . "$JOURNAL_BUNDLE/lib/drivers/claude.sh"
    set_claude_folders() { :; }
    has_project_instructions() { :; }
    print_unattended_tools() { printf 'none'; }
    pull_turn_settings() { [ ! -e "$config/chosen" ] || TURN_EFFORT=high; }
    export CASE
elif [ "$3" != outlives ]; then
    run_headless_turn() { cat "$1/prompt" >> "$1/turns"; }
fi

# Waits in the script of the test itself, past the programs it counts.
await() {
    until "$@"; do command -p sleep 0.1; done
}

# Counts while so many programs run beside it, the waiter and the turn: count_programs <how many>
count_programs() {
    printf 'exec tail -f /dev/null\n' > "$JOURNAL_BUNDLE/wait-for-work.sh"
    STARTED="$folder/started"
    export STARTED
    for name in sleep date cat mv rm jq ps sed grep tr head tail; do
        printf '#!/bin/sh\necho %s >> "$STARTED"\nexec %s "$@"\n' "$name" "$(command -v "$name")" > "$folder/shims/$name"
    done
    chmod +x "$folder/shims/"*
    PATH="$folder/shims:$PATH"
    run_headless codex "$config" model low &
    agent=$!
    # The waiter beside it is a program too, started once, and so is a turn: it is counted from when those run.
    await has_started "$1"
    command -p sleep 0.5
    : > "$STARTED"
    command -p sleep "${REST_SECONDS:-1.5}"
    # Their names, so a program that was started is told apart.
    printf 'started:%s\n' "$(command -p paste -sd ' ' - < "$STARTED")"
    [ "$1" -eq 1 ] || stop_turn
    : > "$config/disconnected"
    printf '\n' 1<> "$config/display/wake"
    wait "$agent"
    echo ended
}

# Whether so many programs of the test run: has_started <how many>
has_started() {
    [ -f "$STARTED" ] && [ "$(command -p grep -c tail "$STARTED")" -ge "$1" ]
}

stop_turn() {
    : > "$config/display/interrupt"
    printf '\n' 1<> "$config/display/wake"
    await test -e "$config/session"
    [ ! -e "$config/turn-stopped" ] || echo stopped
}

# Has the journal bring a message once the first turn is over, and says whether the program of that turn is gone.
stay_after_a_turn() {
    mkdir -p "$config/display"
    printf 'The first line.' > "$config/display/wake-line"
    { run_headless "$(basename "$folder"/bundle/lib/wake/*.sh .sh)" "$config" model low; printf 'failure=%s\n' "$HEADLESS_FAILURE"; } &
    agent=$!
    await test -s "$config/turn.jsonl"
    read -r first _ < "$config/turn-group"
    await grep -qs terminal-work "$folder/report.jsonl"
    kill -0 "$first" && echo stays
    printf 2 > "$folder/revision"
    await has_turns 2
    printf 1 > "$folder/revision"
    cat "$config/turns"
    kill -0 "$first" 2> /dev/null || echo gone
    : > "$config/disconnected"
    printf '\n' 1<> "$config/display/wake"
    wait "$agent"
}

has_turns() {
    has_lines "$config/turns" "$1"
}

has_lines() {
    [ "$(grep -c . "$1")" -ge "$2" ]
}

# The mock Claude: a turn for each line on its input, with a command it left running, which it also waits for once its
# input is closed.
write_mock_claude() {
    mkdir -p "$JOURNAL_BUNDLE/bin"
    cat > "$JOURNAL_BUNDLE/bin/claude" <<'MOCK'
#!/bin/sh
[ "$1" != --help ] || exit 0
config=$CLAUDE_CONFIG_DIR
input=$(readlink "/proc/$$/fd/0")
if [ "$CASE" = effort ]; then
    # It takes a moment to end, as the real one does, and the next program says whether it waited for that.
    [ ! -s "$config/starts" ] ||
        { [ -e "$config/ended" ] && echo 'the next started after it' || echo 'the next started beside it'; } \
            > "$config/order"
    trap 'sleep 1; : > "$config/ended"; exit 0' TERM
fi
printf '%s\n' "$*" >> "$config/starts"
case $CASE in ends | lingers | crashes) left=no ;; *) left=yes ;; esac
if [ "$left" = yes ]; then
    tail -f /dev/null > /dev/null 2>&1 &
    printf '%s\n' "$!" >> "$config/background"
fi
while IFS= read -r message; do
    prompt=$(printf '%s\n' "$message" | jq -r '.message.content')
    printf '%s\n' "$prompt" >> "$config/turns"
    printf '{"type":"system","subtype":"init","session_id":"session-1"}\n'
    [ "$CASE" != crashes ] || { echo 'The mock gave up.' >&2; exit 1; }
    [ "$left" = no ] ||
        printf '{"type":"system","subtype":"background_tasks_changed","tasks":[{"task_id":"b1"}]}\n'
    printf '{"type":"result","is_error":false,"session_id":"session-1","usage":{"output_tokens":1}}\n'
done
case $input in pipe:*) ;; *) exec tail -f /dev/null ;; esac
: > "$config/input-closed"
[ "$CASE" != ends ] || echo 'ended by itself' >> "$config/ended"
[ "$CASE" = ends ] || exec tail -f /dev/null
MOCK
    chmod +x "$JOURNAL_BUNDLE/bin/claude"
}

# Has the journal bring a message once the first turn is over, and writes what each program started with and whether the
# first one and what it left running are still there.
take_a_message() {
    write_mock_claude
    mkdir -p "$config/display"
    printf 'The first line.' > "$config/display/wake-line"
    { run_headless claude "$config" model low; printf 'failure=%s\n' "$HEADLESS_FAILURE"; } &
    agent=$!
    if [ "$CASE" = crashes ]; then
        wait "$agent"
        return
    fi
    await grep -qs '"type":"result"' "$config/turn.jsonl"
    read -r first _ < "$config/turn-group"
    await grep -qs terminal-work "$folder/report.jsonl"
    case $CASE in
        effort) : > "$config/chosen" ;;
        quiet)
            await test -e "$config/input-closed"
            kill -0 "$first" && echo 'input closed'
            ;;
        ends | lingers) await has_ended "$first" ;;
    esac
    printf 2 > "$folder/revision"
    await has_turns 2
    printf 1 > "$folder/revision"
    cat "$config/turns"
    if [ "$CASE" = ends ]; then
        await has_lines "$config/ended" 2
        cat "$config/ended"
    fi
    grep -oE -- '--(input-format|effort) [a-z-]+' "$config/starts"
    [ "$CASE" != effort ] || cat "$config/order"
    if [ -e "$config/background" ]; then
        read -r command < "$config/background"
        ! has_ended "$first" && echo 'the first program runs' || echo 'the first program is gone'
        ! has_ended "$command" && echo 'its command runs' || echo 'its command is gone'
    fi
    : > "$config/disconnected"
    printf '\n' 1<> "$config/display/wake"
    wait "$agent"
}

has_ended() {
    ! kill -0 "$1" 2> /dev/null
}

start_with_a_turn() {
    mkdir -p "$config/display"
    : > "$JOURNAL_ORIGIN_FILE"
    printf 'A long turn.' > "$config/display/wake-line"
}

live_beside_the_waiter() {
    command -p sleep 100 > /dev/null 2>&1 &
    parent=$!
    JOURNAL_PARENT_PID=$parent
    export JOURNAL_PARENT_PID
    run_headless codex "$config" model low &
    agent=$!
    await grep -qs terminal-work "$folder/report.jsonl"
    printf 2 > "$folder/revision"
    await test -s "$config/turns"
    printf 1 > "$folder/revision"
    printf 'turn: %s\n' "$(head -n 1 "$config/turns")"
    kill "$parent"
    # Reaped, as a parent that ended is gone.
    wait "$parent" 2> /dev/null
    wait "$agent"
    echo ended
}

outlive_the_parent() {
    . "$root/domain/Terminals/resources/terminal/lib/running-chats.sh"
    printf 'exec tail -f /dev/null\n' > "$JOURNAL_BUNDLE/wait-for-work.sh"
    run_turn() {
        run_in_new_group sh -c 'until [ -e "$1" ]; do sleep 0.1; done' - "$folder/finish"
    }
    start_with_a_turn
    command -p sleep 100 > /dev/null 2>&1 &
    parent=$!
    command -p sleep 100 > /dev/null 2>&1 &
    process=$!
    mkdir -p "$config/processes"
    printf '%s\n' "$process" > "$config/processes/a.log.pid"
    JOURNAL_PARENT_PID=$parent
    export JOURNAL_PARENT_PID
    run_headless codex "$config" model low &
    agent=$!
    await test -s "$config/turn-group"
    read -r turn _ < "$config/turn-group"
    kill "$parent"
    wait "$parent" 2> /dev/null
    wake_the_agent
    ! kill -0 "$turn" 2> /dev/null || echo 'the turn goes on'
    : > "$folder/finish"
    await test -e "$config/session"
    wake_the_agent
    ! kill -0 "$agent" 2> /dev/null || echo 'it stays for its process'
    kill "$process"
    wait "$process" 2> /dev/null
    printf '\n' 1<> "$config/display/wake"
    wait "$agent"
    echo ended
}

# Has the agent look again, and gives it the time to act on what it sees.
wake_the_agent() {
    printf '\n' 1<> "$config/display/wake"
    command -p sleep 1.5
}

# A line comes during the first turn and waits for it to end, then the launcher asks whether anything still waits for its
# agent, which WAITING answers; the answer is no from the start, which the first line passes by.
take_a_stale_line() {
    printf 'exec tail -f /dev/null\n' > "$JOURNAL_BUNDLE/wait-for-work.sh"
    printf 'cat >> "%s/ended"\n' "$folder" > "$JOURNAL_BUNDLE/journal-hook.sh"
    pull_turn_settings() {
        TURN_WAITING=$WAITING
        [ ! -e "$config/turns" ] || : > "$config/asked"
    }
    run_headless_turn() {
        printf '%s\n' "$(cat "$1/prompt")" >> "$1/turns"
        printf 'session ends\n' > "$1/session-end"
        [ "$(grep -c . "$1/turns")" -gt 1 ] || printf 'The later line.' > "$config/display/wake-line"
    }
    start_with_a_turn
    run_headless codex "$config" model low &
    agent=$!
    await test -s "$folder/ended"
    : > "$config/disconnected"
    printf '\n' 1<> "$config/display/wake"
    wait "$agent"
    cat "$config/turns" "$folder/ended"
}

case "$3" in
    stale) take_a_stale_line ;;
    outlives) outlive_the_parent ;;
    counts) count_programs 1 ;;
    works) start_with_a_turn && count_programs 3 ;;
    lives) live_beside_the_waiter ;;
    stays) stay_after_a_turn ;;
    takes) take_a_message ;;
esac
