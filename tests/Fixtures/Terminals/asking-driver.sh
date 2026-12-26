#!/bin/sh
# Stands in for a driver that shows a question of its own while a line of the journal waits: it says whether the line was
# left alone, answers the question, and prints the line it then gets.
set -u

main() {
    local line
    printf 'AskUserQuestion\n' > "$JOURNAL_DISPLAY_FOLDER/asks"
    printf '/effort high' > "$JOURNAL_DISPLAY_FOLDER/settings-line"
    sleep 1.2
    [ ! -s "$JOURNAL_DISPLAY_FOLDER/settings-line" ] || printf 'left alone\n'
    rm -f "$JOURNAL_DISPLAY_FOLDER/asks"
    until read -r line; do :; done
    printf 'typed %s\n' "$line"
    sleep 0.3
}

main
