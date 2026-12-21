#!/usr/bin/env bash
# Holds a provider open between the turns of its agent: each turn connects to stdio.sock in the folder, one at a time.
#   journal-provider-keep <folder> <seconds it may stay without a turn>
# It ends the provider once no turn came for that long, and removes the folder once the provider ended.
set -euo pipefail

LOOK_SECONDS=2
# How often the provider itself is looked at, so its folder goes soon after it ended and the next one can start.
PAUSE_SECONDS=0.2

main() {
    local folder=$1 idle_seconds=$2 provider listener
    mkfifo "$folder/in" "$folder/out"
    # The provider gets a session of its own, so stopping its turn stops all it started and not this script.
    setsid journal-provider "$folder" < "$folder/in" > "$folder/out" 2> /dev/null &
    provider=$!
    echo "$provider" > "$folder/provider.group"
    # Both ends stay open here: the provider's input does not end with a turn, and what it writes always has a reader.
    exec 3> "$folder/in" 4< "$folder/out"
    socat -t 1 "UNIX-LISTEN:$folder/stdio.sock,fork,max-children=1,mode=0666" \
        "EXEC:journal-provider-attach $folder" 3>&- 4<&- 2> /dev/null &
    listener=$!
    wait_until_unused "$folder" "$provider" "$idle_seconds"
    kill -TERM -- "-$provider" 2> /dev/null || :
    kill "$listener" 2> /dev/null || :
    rm -rf -- "$folder"
}

# Waits until the provider ended, or no turn came for that many seconds.
wait_until_unused() {
    local folder=$1 provider=$2 idle_seconds=$3 last_used=$SECONDS next_look=$SECONDS
    # Nothing is ever written here: reading it with a time limit pauses without starting a program for each pause.
    mkfifo "$folder/pause"
    exec 5<> "$folder/pause"
    while kill -0 "$provider" 2> /dev/null; do
        if [ "$SECONDS" -ge "$next_look" ]; then
            ! has_turn "$folder" || last_used=$SECONDS
            [ "$((SECONDS - last_used))" -lt "$idle_seconds" ] || return 0
            next_look=$((SECONDS + LOOK_SECONDS))
        fi
        read -r -t "$PAUSE_SECONDS" -u 5 || :
    done
}

# Whether a turn is connected now: it holds the lock for as long as it is.
has_turn() {
    ! flock -n "$1/turn.lock" true
}

main "$@"
