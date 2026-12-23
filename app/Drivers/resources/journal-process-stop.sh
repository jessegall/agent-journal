#!/bin/sh
# Ends a process the journal started, or a part of a shell line of the agent, with everything it started itself, also in
# the containers it reached.
#   journal-process-stop <process id> <folder>
#   journal-process-stop --part <part id> <folder>
# <id>.code in the folder shows the journal that nothing of it runs any more, and <id>.left that something still does; it
# writes neither when Docker does not say.
set -eu

WAIT_SECONDS=2
STOPPED_CODE=143
JOURNAL_BUNDLE=${JOURNAL_BUNDLE:-/usr/local/share/journal}

. "$JOURNAL_BUNDLE/lib/end-programs.sh"
. "$JOURNAL_BUNDLE/lib/container-programs.sh"

main() {
    if [ "$1" = --part ]; then
        stop_part "$2" "$3"
    elif is_part_id "$1"; then
        stop_process "$1" "$2"
    else
        stop_group "$1" "$2"
    fi
}

# The command ends first: the program that waits for it then ends what is left and reports the end with its code. One
# that does not is ended as well, and its end is written here.
stop_process() {
    local tries=0
    wait_for_file "$2/$1.group"
    end_leftovers "$1" || true
    while [ "$tries" -lt 10 ] && [ ! -s "$2/$1.code" ]; do
        sleep 0.3
        tries=$((tries + 1))
    done
    [ ! -s "$2/$1.code" ] || return 0
    stop_group "$1" "$2"
    end_rest end_leftovers "$1" "$2"
}

# Ends the program of a turn, by its group.
stop_group() {
    local group
    wait_for_file "$2/$1.group"
    group=$(cat "$2/$1.group")
    send_signal TERM "$group"
    sleep "$WAIT_SECONDS"
    send_signal KILL "$group"
}

stop_part() {
    end_rest end_part "$1" "$2"
}

# Ends what is left here and in containers, and writes how that went: end_rest <function for this machine> <id> <folder>
end_rest() {
    local outcome=1
    mkdir -p "$3"
    if "$1" "$2"; then
        outcome=0
        end_in_containers "$3/commands" "$2" || outcome=$?
    fi
    rm -f -- "$3/$2.left"
    case "$outcome" in
        0) printf '%s\n' "$STOPPED_CODE" > "$3/$2.code" ;;
        1) echo running > "$3/$2.left" ;;
    esac
    return "$outcome"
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
