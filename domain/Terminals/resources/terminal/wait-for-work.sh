#!/bin/sh
# Waits beside a driver in a terminal until work waits for its agent, then reaches the driver the way its owner chose,
# or the driver's own way from its wake file. One waiter lives for each chat, until its driver ends or its folder goes.
# Usage: wait-for-work.sh <driver> <chat folder> <project folder>
set -u

. "$(dirname "$0")/lib/end-programs.sh"
. "$(dirname "$0")/lib/processor-times.sh"

STOPPED_CODE=143
# The seconds between two readings of the processor time that the agent's programs use.
TIMES_SECONDS=60

main() {
    local driver folder root driver_pid origin response status delay endpoint last_sign last_times times now
    driver=$1
    folder=$2
    root=$(real_folder "${3:-}")
    driver_pid=$PPID
    load_wake_file "$driver" || exit 0
    origin=$(read_origin) || exit 0
    acquire_wake_lock "$folder" || exit 0
    # shellcheck disable=SC2064
    trap "release_lock '$folder'" EXIT
    response="$folder/wake.response"
    delay=2
    endpoint=wake
    last_sign=0
    last_times=0
    while is_driver_running "$driver_pid" && [ -d "$folder" ]; do
        last_sign=$(sign_when_due "$origin" "$last_sign")
        times=
        now=$(date +%s)
        if [ $(( now - last_times )) -ge "$TIMES_SECONDS" ]; then
            times=$(processor_times "$folder" "$driver_pid")
            last_times=$now
            report_left_ends "$origin" "$folder"
        fi
        # No other line is asked for while the driver still has to take the last one, which it would replace.
        [ ! -s "${JOURNAL_DISPLAY_FOLDER:-}/wake-line" ] || endpoint=processes
        status=$(post_with_token "$(address_of "$origin" "$endpoint")" "$response" "$response.headers" \
            "$(live_processes "$folder")" "$times") || status=000
        case "$status" in
            200|204)
                [ "$endpoint" != processes ] || take_interrupt "$response.headers" "$folder"
                [ "$status" != 200 ] || take_reply "$endpoint" "$origin" "$folder" "$response" "$root"
                delay=2
                if grep -qi '^Journal-Poll-Processes: yes' "$response.headers"; then
                    [ "$endpoint" != processes ] || sleep "$delay"
                    endpoint=processes
                else
                    [ "$endpoint" = wake ] || [ ! -s "${JOURNAL_DISPLAY_FOLDER:-}/wake-line" ] || sleep "$delay"
                    endpoint=wake
                fi
                ;;
            401|403|404) mark_disconnected "$folder"; exit 0 ;;
            *) sleep "$delay"; delay=$(longer_delay "$delay") ;;
        esac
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
    rm -rf "$1/wake.lock" "$1/wake.response" "$1/wake.response.headers"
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

# The address the waiter asks: whether work waits, or which processes to start and stop.
address_of() {
    case "$2" in
        processes) printf '%s/hooks/journal/processes\n' "$1" ;;
        *) printf '%s/hooks/journal/wake\n' "$1" ;;
    esac
}

# The processes whose runner or command still lives or whose end still has to be reported, as ids=<id>,<id>, so the
# journal ends those whose end never reached it.
live_processes() {
    local file pid ids
    ids=''
    for file in "$1"/processes/*.log.exit; do
        [ ! -f "$file" ] || ids="$ids,$(basename "$file" .log.exit)"
    done
    for file in "$1"/processes/*.log.runner "$1"/processes/*.log.pid; do
        [ -f "$file" ] || continue
        pid=$(cat "$file" 2> /dev/null)
        [ -n "$pid" ] && kill -0 "$pid" 2> /dev/null || continue
        ids="$ids,$(basename "${file%.*}" .log)"
    done
    printf 'ids=%s\n' "${ids#,}"
}

# Reports the ends the journal did not take from their runner, which gave up: report_left_ends <origin> <chat folder>
report_left_ends() {
    local file process runner status
    for file in "$2"/processes/*.log.exit; do
        [ -f "$file" ] || continue
        process=$(basename "$file" .log.exit)
        runner=$(cat "${file%.exit}.runner" 2> /dev/null)
        [ -z "$runner" ] || ! kill -0 "$runner" 2> /dev/null || continue
        status=$(printf 'header = "Authorization: Bearer %s"\n' "$(sed -n 1p "$file")" | curl -q --config - --silent \
            --max-time 10 --connect-timeout 5 --max-redirs 0 --header 'Content-Type: application/json' \
            --data-binary "$(sed -n 2p "$file")" --output /dev/null --write-out '%{http_code}' \
            "$1/shell-segments/$process" 2> /dev/null)
        case "$status" in
            408 | 429) ;;
            2?? | 4??) rm -f -- "$file" ;;
        esac
    done
}

# The folder without links in its path; nothing for one that is not there.
real_folder() {
    [ -z "$1" ] || (cd -P -- "$1" 2> /dev/null && pwd -P)
}

# An interrupt that comes with process work reaches a driver at work, also while a line still waits for it.
take_interrupt() {
    [ "$(read_wake_way "$1" "$2")" != interrupt ] || leave_interrupt_for_display
}

# Process work runs beside the waiter and wake lines go to the driver.
take_reply() {
    local parts
    case "$1" in
        processes)
            stop_processes "$3" "$4"
            parts=$(jq -r '.segments // [] | .[]' "$4")
            [ -z "$parts" ] || stop_parts "$2" "$parts" &
            start_processes "$2" "$3" "$4" "$5"
            ;;
        wake) wake_driver "$(read_wake_way "$4.headers" "$3")" "$3" "$4" ;;
    esac
}

# Every command runs in the project folder the waiter was started for:
# start_processes <origin> <chat folder> <reply> <project folder>
start_processes() {
    local count index process key command
    count=$(jq '.starts | length' "$3")
    index=0
    while [ "$index" -lt "$count" ]; do
        process=$(jq -r ".starts[$index].process" "$3")
        key=$(jq -r ".starts[$index].key" "$3")
        command=$(jq -r ".starts[$index].command" "$3")
        printf '%s\n' "$key" |
            sh "$(dirname "$0")/run-process.sh" "$1" "$2" "$process" "$command" "$4" > /dev/null 2>&1 &
        index=$(( index + 1 ))
    done
}

# A stopped process ends with everything it started; its runner then reports its end. One whose runner has not started
# it yet finds the stop when it does, and never runs.
stop_processes() {
    local process pid
    mkdir -p "$1/processes"
    for process in $(jq -r '.stops[]' "$2"); do
        : > "$1/processes/$process.log.stop"
        pid=$(cat "$1/processes/$process.log.pid" 2> /dev/null) || continue
        end_tree "$pid"
    done
    return 0
}

# Ends the parts of the agent's own shell lines the journal names. Once nothing of a part runs, its end is reported in
# its place; one that still runs is not, so the journal notifies the agent.
stop_parts() {
    local part
    for part in $2; do
        end_part "$part" && report_part_stopped "$1" "$part"
    done
    return 0
}

# The bearer reaches curl on its standard input.
report_part_stopped() {
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" | curl -q --config - --silent \
        --max-time 10 --connect-timeout 5 --max-redirs 0 --output /dev/null \
        --data "signal=stopped&exitCode=$STOPPED_CODE&at=$(date +%s)" "$1/shell-segments/$2"
}

# The bearer reaches curl on its standard input, so no process listing shows it; -q skips every .curlrc.
post_with_token() {
    {
        printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}"
        [ -z "${4:-}" ] || printf 'header = "Journal-Live-Processes: %s"\n' "$4"
        [ -z "${5:-}" ] || printf 'header = "Journal-Processor-Times: %s"\n' "$5"
        printf 'header = "Journal-Takes-Interrupts: yes"\n'
    } | curl -q --config - --silent \
        --max-time 30 --connect-timeout 10 --max-redirs 0 --request POST \
        --dump-header "${3:-/dev/null}" --output "$2" --write-out '%{http_code}' "$1"
}

# Signs by elapsed time so a long wake request does not slow down connection renewal.
sign_when_due() {
    local now last
    now=$(date +%s)
    last=$2
    if [ $(( now - last )) -ge 30 ]; then
        post_with_token "$1/terminal/sessions/sign" /dev/null > /dev/null
        last=$now
    fi
    printf '%s\n' "$last"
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
