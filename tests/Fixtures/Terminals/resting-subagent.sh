#!/bin/sh
# Lets a subagent rest in run_headless: resting-subagent.sh <folder> <root of the repository> <counts|works|lives>
# "counts" writes how many programs it started while at rest, for REST_SECONDS seconds, beside a waiter that says
# nothing, and "works" how many during a turn, which it then stops. "lives" runs it beside the waiter of the bundle: the
# journal gets a message, and then the parent ends.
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
pull_context_window() { :; }
if [ "$3" = works ]; then
    run_turn() { run_in_new_group tail -f /dev/null; }
    # The turn is followed as that of a driver is, which starts one more program.
    PROVIDER_LINES='^refused'
else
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

case "$3" in
    counts) count_programs 1 ;;
    works) start_with_a_turn && count_programs 3 ;;
    lives) live_beside_the_waiter ;;
esac
