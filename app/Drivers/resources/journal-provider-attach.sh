#!/bin/sh
# One turn's connection to a provider that is held open: its standard input goes to the provider, and what the provider
# writes comes back, after one line that says it is open.
#   journal-provider-attach <folder>
set -eu

OPEN_LINE='{"journal":"open"}'
# The last line of a turn that ends well, which leaves the provider open. Any other end of the connection, such as a turn
# that is stopped or a journal that ends, ends the provider too.
KEEP_LINE='{"journal":"keep"}'
# The code sed ends with at the line that keeps the provider; it ends with 0 when the turn just leaves.
KEPT=10

main() {
    local folder=$1 reader writer code=0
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
    sed -u "/^$KEEP_LINE\$/Q $KEPT" <&6 > "$folder/in" 5>&- 6<&- &
    writer=$!
    bring_words "$folder/out" "$writer" 5>&- 6<&- &
    reader=$!
    wait "$writer" || code=$?
    # The reader is gone before the next turn comes, as it would take the words of that one.
    kill "$reader" 2> /dev/null || :
    wait "$reader" || :
    if [ "$code" -eq "$KEPT" ]; then
        : > "$folder/turn.lock"
    else
        kill -s TERM -- "-$(cat "$folder/provider.group")" 2> /dev/null || :
    fi
}

# Brings what the provider writes, and stops the one that passes the turn's lines on once the provider ended.
bring_words() {
    local words=
    trap 'kill "$words" 2> /dev/null; wait "$words"; exit 0' TERM
    cat "$1" &
    words=$!
    wait "$words" || :
    kill "$2" 2> /dev/null || :
}

main "$@"
