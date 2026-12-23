#!/bin/sh
# Ends a process the journal started, or a part of a shell line of the agent, with everything it started itself.
#   journal-process-stop <process id> <folder>
#   journal-process-stop --part <part id> <folder>
set -eu

WAIT_SECONDS=2
STOPPED_CODE=143

main() {
    if [ "$1" = --part ]; then
        stop_part "$2" "$3"
    else
        stop_process "$1" "$2"
    fi
}

stop_process() {
    local file group
    file="$2/$1.group"
    wait_for_file "$file"
    group=$(cat "$file")
    send_signal TERM "$group"
    sleep "$WAIT_SECONDS"
    send_signal KILL "$group"
}

# The code in the folder tells the journal that nothing of the part runs any more; without it, the part still runs.
stop_part() {
    . "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/end-programs.sh"
    end_part "$1" || return 1
    mkdir -p "$2"
    printf '%s\n' "$STOPPED_CODE" > "$2/$1.code"
}

# A process stopped right after its start may not have written its group yet.
wait_for_file() {
    [ -s "$1" ] || sleep "$WAIT_SECONDS"
}

# A group that ended already takes no signal, which is fine.
send_signal() {
    kill -s "$1" -- "-$2" 2> /dev/null || true
}

main "$@"
