#!/bin/sh
# Holds a provider open between the turns of its agent: each turn connects to stdio.sock in the folder, one at a time.
#   journal-provider-keep <folder> <seconds it may stay without a turn>
# It ends the provider once no turn came for that long or the folder is gone, and removes the folder once it ended.
set -eu

main() {
    local folder=$1 idle_seconds=$2 provider listener guard
    mkfifo "$folder/in" "$folder/out"
    : > "$folder/turn.lock"
    # The provider gets a session of its own, so stopping its turn stops all it started and not this script.
    setsid journal-provider "$folder" < "$folder/in" > "$folder/out" 2> /dev/null &
    provider=$!
    echo "$provider" > "$folder/provider.group"
    # Both ends stay open here: the provider's input does not end with a turn, and what it writes always has a reader.
    exec 3> "$folder/in" 4< "$folder/out"
    socat -t 1 "UNIX-LISTEN:$folder/stdio.sock,fork,max-children=1,mode=0666" \
        "EXEC:journal-provider-attach $folder" 3>&- 4<&- 2> /dev/null &
    listener=$!
    end_unused "$folder" "$provider" "$idle_seconds" 3>&- 4<&- &
    guard=$!
    # The system says when the provider ended, so nothing has to look for it.
    wait "$provider" || :
    kill "$guard" "$listener" 2> /dev/null || :
    rm -rf -- "$folder"
}

# Ends the provider once no turn came for that many seconds. It sleeps for what is left of that time, and longer while a
# turn is connected.
end_unused() {
    local folder=$1 provider=$2 left=$3 idle_seconds=$3 used sleeper=
    trap 'kill "$sleeper" 2> /dev/null; exit 0' TERM
    while [ "$left" -gt 0 ]; do
        sleep "$left" &
        sleeper=$!
        wait "$sleeper" || :
        # A folder that is gone has no lock to read, and no turn will come to it.
        used=$(print_last_use "$folder" 2> /dev/null) || break
        left=$((used + idle_seconds - $(date +%s)))
    done
    end_provider "$provider"
}

# Ends the provider with all it started, also what does not end when asked.
end_provider() {
    local looks=0
    # The keeper goes on once the first program ended, and then stops this one, which may have others still to end.
    trap '' TERM
    kill -s TERM -- "-$1" 2> /dev/null || return 0
    while kill -0 -- "-$1" 2> /dev/null; do
        [ "$looks" -lt 20 ] || break
        looks=$((looks + 1))
        sleep 0.1
    done
    kill -s KILL -- "-$1" 2> /dev/null || :
}

# When a turn was connected last, in seconds: now, after waiting for it, when one still is. A turn holds the lock for as
# long as it is there, and renews its time when it comes and when it goes.
print_last_use() {
    if flock -n "$1/turn.lock" true; then
        date -r "$1/turn.lock" +%s
    else
        flock "$1/turn.lock" true
        date +%s
    fi
}

main "$@"
