#!/bin/sh
# Shows the start screen the journal sends, saves the terminal state before and after it, and records what was chosen.
set -u
. "$JOURNAL_BUNDLE/lib/menu.sh"

main() {
    local folder=$1 before after status=0
    stty rows 17 cols 72
    before=$(stty -g)
    run_one_screen "$folder/start-screen.json" > "$folder/values" || status=$?
    after=$(stty -g)
    printf '%s\n%s\n' "$before" "$after" > "$folder/modes"
    printf '%s\n' "$status" > "$folder/status"
}

main "$@"
