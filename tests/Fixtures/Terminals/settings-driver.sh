#!/bin/sh
# Stands in for a driver whose model is chosen in the journal: it leaves the line for the display as the waiter does, and
# prints the line it then gets and the Enter that confirms it. A terminal without input gives an end first: it reads on.
set -u

main() {
    local line answer
    printf '/model opus' > "$JOURNAL_DISPLAY_FOLDER/settings-line"
    until read -r line; do :; done
    printf 'typed %s\n' "$line"
    read -r answer
    printf 'confirmed with [%s]\n' "$answer"
    sleep 0.3
}

main
