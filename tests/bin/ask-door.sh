#!/bin/sh
# Asks a door on the network while localhost is asked as the hooks of agents do, and fails when localhost misses one:
#   sh tests/bin/ask-door.sh <address> <port of the door> <port on localhost> [<path on localhost>]
# Exit 0: every request was answered. 1: one was missed or the door went in a circle. 2: nothing could be judged.
set -eu

# How many requests localhost gets before and after the door is asked, and while it is.
QUIET_REQUESTS=100
BUSY_REQUESTS=300

# How many requests the door gets, and how many of them at once.
DOOR_REQUESTS=60
DOOR_AT_ONCE=4

# How many connections one request leaves at most: both ends of its own.
LEFT_CONNECTIONS=2

main() {
    [ "$#" -ge 3 ] || { sed -n '2,4s/^# *//p' "$0" >&2; return 2; }
    local address=$1 door=$2 port=$3 path=${4:-/up} folder status=0
    folder=$(mktemp -d "${TMPDIR:-/tmp}/ask-door.XXXXXX")
    # The name is filled in now, as it is gone once main ends.
    # shellcheck disable=SC2064
    trap "rm -rf '$folder'" 0
    trap 'exit 2' 1 2 15

    ask_localhost "$port" "$path" "$QUIET_REQUESTS" > "$folder/before"
    if ! print_answers 'localhost before' "$folder/before" "$QUIET_REQUESTS"; then
        echo 'Localhost missed requests before the door was asked, so this says nothing about the door.' >&2
        return 2
    fi

    # In a circle one request goes on by itself until the machine has no port left, so the rest waits for the first.
    ask_door "$address" "$door" 1 > "$folder/first"
    if [ "$(list_connections "$address" "$door" | wc -l)" -gt "$LEFT_CONNECTIONS" ]; then
        echo 'The first request to the door went in a circle. Take the container of the door away now: the circle goes on.'
        return 1
    fi

    ask_door "$address" "$door" "$DOOR_REQUESTS" > "$folder/door" &
    ask_localhost "$port" "$path" "$BUSY_REQUESTS" > "$folder/during" &
    watch_connections "$address" "$door" "$folder"
    wait
    ask_localhost "$port" "$path" "$QUIET_REQUESTS" > "$folder/after"

    print_answers 'localhost during' "$folder/during" "$BUSY_REQUESTS" || status=1
    print_answers 'localhost after' "$folder/after" "$QUIET_REQUESTS" || status=1
    print_answers 'door' "$folder/door" "$DOOR_REQUESTS" || status=1
    print_circle "$folder" || status=1
    return "$status"
}

# Asks localhost twenty times a second, each time over a new connection as every hook has its own. It stops at the first
# request that is not answered in five seconds, which a busy machine still makes and a standstill does not.
ask_localhost() {
    curl -q --silent --noproxy '*' --fail-early --max-time 5 --rate 20/s --header 'Connection: close' \
        --output /dev/null --write-out '%{http_code} %{time_total}\n' "http://127.0.0.1:$1$2?[1-$3]" || :
}

# Asks the door for a path it does not have, which it answers by itself: ask_door <address> <port> <requests>
ask_door() {
    curl -q --silent --noproxy '*' --insecure --max-time 5 --parallel --parallel-max "$DOOR_AT_ONCE" \
        --header 'Connection: close' --output /dev/null --write-out '%{http_code} %{time_total}\n' \
        "https://$1:$2/ask-door?[1-$3]" || :
}

# Notes each second how many connections to the door start at the address of the door itself, until localhost was asked.
# Those that wait for their port to be free again are left out.
watch_connections() {
    local moment=0
    while [ "$moment" -lt 15 ]; do
        list_connections "$1" "$2" | wc -l | tr -d ' ' >> "$3/connections"
        moment=$((moment + 1))
        sleep 1
    done
}

# The connections from the address to its own door, one a line; macOS writes a port behind a dot and Linux behind a colon.
list_connections() {
    local pattern
    pattern=$(printf '%s' "$1" | sed 's/\./\\./g')
    netstat -an 2> /dev/null | grep -E "[[:space:]]$pattern[.:]$2[[:space:]]+$pattern[.:][0-9]+[[:space:]]" |
        grep -v TIME_WAIT || :
}

# Prints how many of the requests were answered and the slowest answer, and fails when one was not:
# print_answers <name> <file> <requests>
print_answers() {
    local answered slowest
    answered=$(grep -cv '^000 ' "$2") || :
    slowest=$(cut -d ' ' -f 2 "$2" | sort -n | tail -n 1)
    printf '%s: %s of %s answered, slowest %s s\n' "$1" "${answered:-0}" "$3" "${slowest:-none}"
    [ "${answered:-0}" -eq "$3" ]
}

# Prints the most connections seen from the address to its own door, and fails when there were more than were made here:
# each one has two ends on this machine.
print_circle() {
    local most
    most=$(sort -n "$1/connections" | tail -n 1)
    printf 'connections from the address to itself: %s at most, %s expected at most\n' "$most" "$((DOOR_AT_ONCE * 2))"
    [ "$most" -le "$((DOOR_AT_ONCE * 2))" ]
}

main "$@"
