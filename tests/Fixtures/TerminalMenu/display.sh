#!/bin/sh
# Saves the terminal state before and after the menu and records its result outside the alternate screen.
set -u
. "$JOURNAL_BUNDLE/lib/menu.sh"

main() {
    local folder=$1 before after status=0
    stty rows 17 cols 72
    before=$(stty -g)
    menu_run "$folder/menu.json" "$folder/state.json" > "$folder/values" || status=$?
    after=$(stty -g)
    printf '%s\n%s\n' "$before" "$after" > "$folder/modes"
    printf '%s\n' "$status" > "$folder/status"
}

main "$@"
