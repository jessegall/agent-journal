#!/usr/bin/env bash
# One turn's connection to a provider that is held open: its standard input goes to the provider, and what the provider
# writes comes back, after one line that says it is open.
#   journal-provider-attach <folder>
# A turn that ends well sends the line below last, which leaves the provider open. Any other end of the connection, such
# as a turn that is stopped or a journal that ends, ends the provider too.
set -euo pipefail

OPEN_LINE='{"journal":"open"}'
KEEP_LINE='{"journal":"keep"}'
LOOK_SECONDS=1

main() {
    local folder=$1 reader is_kept=no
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
    pass_lines "$reader" > "$folder/in" || is_kept=yes
    kill "$reader" 2> /dev/null || :
    [ "$is_kept" = yes ] || kill -TERM -- "-$(cat "$folder/provider.group")" 2> /dev/null || :
}

# Passes the turn's lines on until it leaves or the provider ended; fails, with 1, at the line that keeps the provider.
pass_lines() {
    local reader=$1 line="" part code
    while :; do
        code=0
        IFS= read -r -t "$LOOK_SECONDS" part || code=$?
        line=$line$part
        if [ "$code" -eq 0 ]; then
            [ "$line" != "$KEEP_LINE" ] || return 1
            printf '%s\n' "$line"
            line=""
        elif [ "$code" -le 128 ] || ! kill -0 "$reader" 2> /dev/null; then
            return 0
        fi
    done
}

main "$@"
