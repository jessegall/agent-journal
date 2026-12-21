#!/bin/sh
# Waits beside a driver in a terminal until work waits for its agent, then reaches the driver the way its owner chose,
# or the driver's own way from its wake file. One waiter lives for each chat, until its driver ends or its folder goes.
# Usage: wait-for-work.sh <driver> <chat folder>
set -u

main() {
    local driver folder driver_pid origin response status delay request_count
    driver=$1
    folder=$2
    driver_pid=$PPID
    load_wake_file "$driver" || exit 0
    origin=$(read_origin) || exit 0
    acquire_wake_lock "$folder" || exit 0
    # shellcheck disable=SC2064
    trap "release_lock '$folder'" EXIT
    response="$folder/wake.response"
    delay=2
    request_count=0
    while is_driver_running "$driver_pid" && [ -d "$folder" ]; do
        request_count=$(sign_now_and_then "$origin" "$request_count")
        record_processes "$origin" "$folder"
        status=$(request_wake "$origin" "$response")
        case "$status" in
            200) wake_driver "$(read_wake_way "$response.headers" "$folder")" "$folder" "$response"; delay=2 ;;
            204) delay=2 ;;
            401|403|404) mark_disconnected "$folder"; exit 0 ;;
            *) delay=$(longer_delay "$delay") ;;
        esac
        sleep "$delay"
    done
}

# The driver's wake file beside this script says how to reach it; a driver without one is not waited for.
load_wake_file() {
    local file
    file="$(dirname "$0")/lib/wake/$1.sh"
    [ -f "$file" ] || return 1
    # shellcheck disable=SC1090
    . "$file"
}

read_origin() {
    local file
    file=${JOURNAL_ORIGIN_FILE:-}
    [ -s "$file" ] || return 1
    head -n 1 "$file"
}

# A lock folder holds the waiter's process id; a lock whose waiter is gone is taken over.
acquire_wake_lock() {
    local lock holder
    lock="$1/wake.lock"
    if mkdir "$lock" 2> /dev/null; then
        printf '%s\n' "$$" > "$lock/pid"
        return 0
    fi
    holder=$(cat "$lock/pid" 2> /dev/null)
    [ -n "$holder" ] && kill -0 "$holder" 2> /dev/null && return 1
    rm -rf "$lock"
    mkdir "$lock" 2> /dev/null || return 1
    printf '%s\n' "$$" > "$lock/pid"
}

release_lock() {
    rm -rf "$1/wake.lock" "$1/wake.response" "$1/wake.response.headers" "$1/processes.json"
}

# The journal refused the chat's token while the driver runs, so it ended the chat's run: the journal command shows
# the disconnected screen once the driver stops, and the display around the driver stops it at once.
mark_disconnected() {
    : > "$1/disconnected"
    [ -z "${JOURNAL_DISPLAY_FOLDER:-}" ] || : > "$JOURNAL_DISPLAY_FOLDER/disconnected"
}

is_driver_running() {
    kill -0 "$1" 2> /dev/null
}

# The journal answers with the processes its agent started and stopped; each runs in the chat's folder beside this waiter.
record_processes() {
    local work
    work="$2/processes.json"
    [ "$(post_with_token "$1/hooks/journal/terminal-processes" "$work" || printf '000')" = 200 ] || return 0
    start_processes "$1" "$2" "$work"
    start_subagents "$2" "$work"
    stop_processes "$2" "$work"
    rm -f -- "$work"
}

start_processes() {
    local count index process key command
    count=$(jq '.starts | length' "$3")
    index=0
    while [ "$index" -lt "$count" ]; do
        process=$(jq -r ".starts[$index].process" "$3")
        key=$(jq -r ".starts[$index].key" "$3")
        command=$(jq -r ".starts[$index].command" "$3")
        printf '%s\n' "$key" |
            sh "$(dirname "$0")/run-process.sh" "$1" "$2" "$process" "$command" > /dev/null 2>&1 &
        index=$(( index + 1 ))
    done
}

# Each subagent of the driver's agent starts without a window, apart from this waiter, and ends with the driver.
start_subagents() {
    local count index
    count=$(jq '.subagents // [] | length' "$2")
    index=0
    while [ "$index" -lt "$count" ]; do
        jq -c ".subagents[$index]" "$2" > "$1/subagent-$index.json"
        start_subagent "$1/subagent-$index.json" "$1/subagents.log"
        index=$(( index + 1 ))
    done
}

# The subagent gets nothing of the session it is started from: neither its key nor what its driver says of itself.
start_subagent() (
    JOURNAL_PARENT_PID=$driver_pid
    export JOURNAL_PARENT_PID
    unset JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_DISPLAY_FOLDER JOURNAL_SESSION_FILE JOURNAL_CONTEXT_USAGE_READER \
        JOURNAL_MENU_FOLDER JOURNAL_MENU_OWNER CLAUDECODE CLAUDE_CONFIG_DIR CLAUDE_PID CLAUDE_EFFORT \
        CLAUDE_CODE_SESSION_ID CLAUDE_CODE_CHILD_SESSION CLAUDE_CODE_CHILD_NOTES_DIR CLAUDE_CODE_ENTRYPOINT \
        CLAUDE_CODE_EXECPATH CLAUDE_CODE_MESSAGING_SOCKET CLAUDE_CODE_MESSAGING_TOKEN CLAUDE_CODE_SESSION_ATTENDED \
        CLAUDE_CODE_STARTER_READS_FOLDER_SETTINGS
    # A driver that runs in a chat folder has its home there, which is not the user's own.
    case "${CODEX_HOME:-}" in "$JOURNAL_SERVER_FOLDER"/*) unset CODEX_HOME ;; esac
    # A process group of its own, so what ends this waiter leaves the subagent alone; a Mac has no setsid.
    if command -v setsid > /dev/null 2>&1; then
        setsid sh "$(dirname "$0")/launcher.sh" subagent < "$1" >> "$2" 2>&1 &
    else
        set -m
        sh "$(dirname "$0")/launcher.sh" subagent < "$1" >> "$2" 2>&1 &
    fi
)

# A stopped process ends with everything it started; its runner then reports its end.
stop_processes() {
    local process pid
    for process in $(jq -r '.stops[]' "$2"); do
        pid=$(cat "$1/processes/$process.log.pid" 2> /dev/null) || continue
        pkill -TERM -P "$pid" 2> /dev/null
        kill -TERM "$pid" 2> /dev/null
    done
    return 0
}

request_wake() {
    post_with_token "$1/hooks/journal/terminal-wake" "$2" "$2.headers" || printf '000'
}

# The bearer reaches curl on its standard input, so no process listing shows it; -q skips every .curlrc.
post_with_token() {
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" | curl -q --config - --silent \
        --max-time 30 --connect-timeout 10 --max-redirs 0 --request POST \
        --dump-header "${3:-/dev/null}" --output "$2" --write-out '%{http_code}' "$1"
}

# Every fifteenth question the waiter also signs, so the chat stays connected while its driver runs.
sign_now_and_then() {
    [ $(( $2 % 15 )) -eq 0 ] && post_with_token "$1/terminal/sessions/sign" /dev/null > /dev/null
    printf '%s\n' $(( $2 + 1 ))
}

# The way the journal's answer names; the driver's own way when it names none or one the driver cannot take yet.
read_wake_way() {
    local way
    way=$(tr -d '\r' < "$1" 2> /dev/null | sed -n 's/^[Jj]ournal-[Ww]ake-[Ww]ay: *//p' | head -n 1)
    # Without a window every line is taken as a turn of its own by the script that runs the driver.
    [ "${JOURNAL_HEADLESS:-}" != yes ] || [ "$way" = interrupt ] || way=typing
    case "$way" in
        typing) is_behind_display && printf 'typing\n' || printf 'own\n' ;;
        channel) is_channel_open "$2" && printf 'channel\n' || printf 'own\n' ;;
        interrupt) is_behind_display && printf 'interrupt\n' || printf 'none\n' ;;
        *) printf 'own\n' ;;
    esac
}

# Typing needs the display that owns the driver's terminal.
is_behind_display() {
    [ -d "${JOURNAL_DISPLAY_FOLDER:-}" ]
}

wake_driver() {
    case "$1" in
        typing) leave_line_for_display "$3" ;;
        channel) wake_by_channel "$2" "$3" ;;
        interrupt) leave_interrupt_for_display ;;
        none) ;;
        *) start_turn_from_hook "$2" "$3" || type_behind_display "$3" ;;
    esac
}

# A driver its own way cannot reach yet, such as Codex before its first turn, gets the line typed.
type_behind_display() {
    is_behind_display && leave_line_for_display "$1"
}

# The display types the line once nobody types; it is written whole before the display can see it.
leave_line_for_display() {
    cp "$1" "$JOURNAL_DISPLAY_FOLDER/wake-line.next"
    mv "$JOURNAL_DISPLAY_FOLDER/wake-line.next" "$JOURNAL_DISPLAY_FOLDER/wake-line"
}

# The display presses Escape in the driver, which stops its turn as a user's Escape would.
leave_interrupt_for_display() {
    : > "$JOURNAL_DISPLAY_FOLDER/interrupt"
}

longer_delay() {
    local next
    next=$(( $1 * 2 ))
    [ "$next" -gt 30 ] && next=30
    printf '%s\n' "$next"
}

main "$@"
