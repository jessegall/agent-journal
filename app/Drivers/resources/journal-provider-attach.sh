#!/bin/sh
# One turn's connection to a provider that is held open: its standard input goes to the provider, and what the provider
# writes comes back, after one line that says it is open.
#   journal-provider-attach <folder>
# A turn that ends well sends the line below last, which leaves the provider open. Any other end of the connection, such
# as a turn that is stopped or a journal that ends, ends the provider too.
set -eu

OPEN_LINE='{"journal":"open"}'
KEEP_LINE='{"journal":"keep"}'
LOOK_SECONDS=1

main() {
    local folder=$1 reader passer watcher code=0 is_kept=no
    # Held until this turn is gone, however it ends, so the provider is seen in use.
    exec 5> "$folder/turn.lock"
    flock 5
    kill -0 "$(cat "$folder/provider.group")" 2> /dev/null || exit 0
    printf '%s\n' "$OPEN_LINE"
    # A stop of the turn ends the group named here, which another driver's turn may have changed.
    mkdir -p "$(dirname "$folder")/processes"
    cp "$folder/provider.group" "$(dirname "$folder")/processes/turn.group"
    cat "$folder/out" 5>&- &
    reader=$!
    exec 3<&0
    pass_lines <&3 > "$folder/in" &
    passer=$!
    watch_reader "$reader" "$passer" &
    watcher=$!
    wait "$passer" || code=$?
    kill "$watcher" 2> /dev/null || :
    [ "$code" -ne 1 ] || is_kept=yes
    kill "$reader" 2> /dev/null || :
    [ "$is_kept" = yes ] || kill -s TERM -- "-$(cat "$folder/provider.group")" 2> /dev/null || :
}

# Passes the turn's lines on until it leaves or the provider ended; fails, with 1, at the line that keeps the provider.
pass_lines() {
    local line
    while IFS= read -r line; do
        [ "$line" != "$KEEP_LINE" ] || return 1
        printf '%s\n' "$line"
    done
}

# Ends the input reader when the provider's output closes.
watch_reader() {
    while kill -0 "$1" 2> /dev/null; do
        sleep "$LOOK_SECONDS"
    done
    kill "$2" 2> /dev/null || :
}

main "$@"
