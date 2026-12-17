#!/bin/sh
# Waits beside a program in a terminal until work waits for its agent, then reaches the program the way its owner chose:
# through the exit of Claude's background hook, or a line queued for Codex's conversation. One waiter lives for each chat.
# Usage: wait-for-work.sh <claude|codex> <chat folder>
set -u

main() {
    local program folder program_pid origin answer status delay asked
    program=$1
    folder=$2
    program_pid=$PPID
    origin=$(read_origin) || exit 0
    take_lock "$folder" || exit 0
    # shellcheck disable=SC2064
    trap "release_lock '$folder'" EXIT
    answer="$folder/wake.answer"
    delay=2
    asked=0
    while program_lives "$program_pid"; do
        asked=$(sign_now_and_then "$origin" "$asked")
        take_processes "$origin" "$folder"
        status=$(ask_wake "$origin" "$answer")
        case "$status" in
            200) wake_program "$(chosen_way "$program" "$answer.headers" "$folder")" "$folder" "$answer"; delay=2 ;;
            204) delay=2 ;;
            401|403|404) mark_disconnected "$folder"; exit 0 ;;
            *) delay=$(longer_delay "$delay") ;;
        esac
        sleep "$delay"
    done
}

read_origin() {
    local file
    file=${JOURNAL_ORIGIN_FILE:-}
    [ -s "$file" ] || return 1
    head -n 1 "$file"
}

# A lock folder holds the waiter's process id; a lock whose waiter is gone is taken over.
take_lock() {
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
    rm -rf "$1/wake.lock" "$1/wake.answer" "$1/wake.answer.headers" "$1/processes.json"
}

# The journal refused the chat's token while the program runs, so it ended the chat's run: the journal command shows
# the disconnected screen once the program stops, and the display around the program stops it at once.
mark_disconnected() {
    : > "$1/disconnected"
    [ -z "${JOURNAL_DISPLAY_FOLDER:-}" ] || : > "$JOURNAL_DISPLAY_FOLDER/disconnected"
}

program_lives() {
    kill -0 "$1" 2> /dev/null
}

# The journal answers with the processes its agent started and stopped; each runs in the chat's folder beside this waiter.
take_processes() {
    local work
    work="$2/processes.json"
    [ "$(post_with_token "$1/hooks/journal/terminal-processes" "$work" || printf '000')" = 200 ] || return 0
    start_processes "$1" "$2" "$work"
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
        sh "$(dirname "$0")/run-process.sh" "$1" "$2" "$process" "$key" "$command" > /dev/null 2>&1 &
        index=$(( index + 1 ))
    done
}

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

ask_wake() {
    post_with_token "$1/hooks/journal/terminal-wake" "$2" "$2.headers" || printf '000'
}

# The bearer reaches curl on its standard input, so no process listing shows it; -q skips every .curlrc.
post_with_token() {
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" | curl -q --config - --silent \
        --max-time 30 --connect-timeout 10 --max-redirs 0 --request POST \
        --dump-header "${3:-/dev/null}" --output "$2" --write-out '%{http_code}' "$1"
}

# Every fifteenth question the waiter also signs, so the chat stays connected while its program runs.
sign_now_and_then() {
    [ $(( $2 % 15 )) -eq 0 ] && post_with_token "$1/terminal/sessions/sign" /dev/null > /dev/null
    printf '%s\n' $(( $2 + 1 ))
}

# The way the journal's answer names; the program's own way when it names none or one this waiter cannot take yet.
chosen_way() {
    local way
    way=$(tr -d '\r' < "$2" 2> /dev/null | sed -n 's/^[Jj]ournal-[Ww]ake-[Ww]ay: *//p' | head -n 1)
    case "$way" in
        background_hook | queue) printf '%s\n' "$way" ;;
        typing) is_behind_display && printf 'typing\n' || own_way "$1" ;;
        channel) is_channel_open "$3" && printf 'channel\n' || own_way "$1" ;;
        *) own_way "$1" ;;
    esac
}

# The channel beside Claude says it is open once Claude took it.
is_channel_open() {
    [ -f "$1/channel-open" ]
}

# Typing needs the display that owns the program's terminal.
is_behind_display() {
    [ -d "${JOURNAL_DISPLAY_FOLDER:-}" ]
}

own_way() {
    case "$1" in
        claude) printf 'background_hook\n' ;;
        *) printf 'queue\n' ;;
    esac
}

wake_program() {
    case "$1" in
        background_hook) wake_claude "$3" ;;
        queue) wake_codex "$2" "$3" ;;
        typing) leave_line_for_display "$3" ;;
        channel) leave_line_for_channel "$2" "$3" ;;
    esac
}

# Claude starts a turn with what a background hook writes to its error output when the hook ends with 2.
wake_claude() {
    cat "$1" >&2
    exit 2
}

# Codex takes a queued line as a turn of its own once it is idle and its prompt is empty.
wake_codex() {
    local thread
    thread=$(cat "$1/session" 2> /dev/null)
    [ -n "$thread" ] || return 0
    env CODEX_HOME="$1" codex queue --thread "$thread" --message "$(cat "$2")" > /dev/null 2>&1 || return 0
}

# The display types the line once nobody types; it is written whole before the display can see it.
leave_line_for_display() {
    cp "$1" "$JOURNAL_DISPLAY_FOLDER/wake-line.next"
    mv "$JOURNAL_DISPLAY_FOLDER/wake-line.next" "$JOURNAL_DISPLAY_FOLDER/wake-line"
}

# The channel passes the line on to Claude; it is written whole before the channel can see it.
leave_line_for_channel() {
    cp "$2" "$1/channel-line.next"
    mv "$1/channel-line.next" "$1/channel-line"
}

longer_delay() {
    local next
    next=$(( $1 * 2 ))
    [ "$next" -gt 30 ] && next=30
    printf '%s\n' "$next"
}

main "$@"
