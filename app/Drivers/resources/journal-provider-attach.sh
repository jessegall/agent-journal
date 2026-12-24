#!/bin/sh
# One turn's connection to a provider that is held open: its standard input goes to the provider, and what the provider
# writes comes back, after one line that says it is open.
#   journal-provider-attach <folder>
# A turn that ends well sends the line below last, which leaves the provider open. Any other end of the connection, such
# as a turn that is stopped or a journal that ends, ends the provider too.
set -eu

OPEN_LINE='{"journal":"open"}'
KEEP_LINE='{"journal":"keep"}'
# The code sed ends with at the line that keeps the provider; it ends with 0 when the turn just leaves.
KEPT=10
LOOK_SECONDS=0.5

main() {
    local folder=$1 reader writer watcher code=0
    # Held until this turn is gone, however it ends, so the provider is seen in use.
    exec 5> "$folder/turn.lock"
    flock 5
    kill -0 "$(cat "$folder/provider.group")" 2> /dev/null || exit 0
    printf '%s\n' "$OPEN_LINE"
    # A stop of the turn ends the group named here, which another driver's turn may have changed.
    mkdir -p "$(dirname "$folder")/processes"
    cp "$folder/provider.group" "$(dirname "$folder")/processes/turn.group"
    # A command behind & reads nothing of its own accord, so the turn's input is passed on by name.
    exec 6<&0
    cat "$folder/out" 5>&- 6<&- &
    reader=$!
    sed -u "/^$KEEP_LINE\$/Q $KEPT" <&6 > "$folder/in" 5>&- 6<&- &
    writer=$!
    stop_after "$reader" "$writer" > /dev/null 5>&- 6<&- &
    watcher=$!
    wait "$writer" || code=$?
    kill "$reader" "$watcher" 2> /dev/null || :
    [ "$code" -eq "$KEPT" ] || kill -s TERM -- "-$(cat "$folder/provider.group")" 2> /dev/null || :
}

# Stops the one that passes the turn's lines on once the provider, whose words the reader brings, has ended.
stop_after() {
    while kill -0 "$1" 2> /dev/null; do sleep "$LOOK_SECONDS"; done
    kill "$2" 2> /dev/null || :
}

main "$@"
