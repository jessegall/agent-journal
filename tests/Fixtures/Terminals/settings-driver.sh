#!/bin/sh
# Stands in for a driver whose model is chosen in the journal: it leaves the line for the display as the waiter does, and
# prints the line it then gets and the Enter that confirms it.
set -u

main() {
    local line answer
    printf '/model opus' > "$JOURNAL_DISPLAY_FOLDER/settings-line"
    read -r line
    printf 'typed %s\n' "$line"
    read -r answer
    printf 'confirmed with [%s]\n' "$answer"
    sleep 0.3
}

main
