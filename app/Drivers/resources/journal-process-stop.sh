#!/bin/sh
# Ends a process the journal started, with everything it started itself.
#   journal-process-stop <process id> <folder>
set -eu

WAIT_SECONDS=2

main() {
    local file group
    file="$2/$1.group"
    wait_for_file "$file"
    group=$(cat "$file")
    send_signal TERM "$group"
    sleep "$WAIT_SECONDS"
    send_signal KILL "$group"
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
