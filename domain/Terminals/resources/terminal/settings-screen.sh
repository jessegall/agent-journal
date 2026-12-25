#!/bin/sh
# Shows the settings of the running conversation over its driver until Esc or F12; an item opens its list, and the
# option chosen is kept for the conversation's agent.
set -u

. "$JOURNAL_BUNDLE/lib/signed-request.sh"
. "$JOURNAL_BUNDLE/lib/menu.sh"
. "$JOURNAL_BUNDLE/lib/screen-requests.sh"

SETTINGS_SCREEN=/terminal/menus/v1/settings

main() {
    local origin folder
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE") || exit 1
    keep_work_folder
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || exit 1
    show_settings "$origin" "$folder"
}

# The settings screen the journal sends for this run, until it is left.
show_settings() {
    local origin=$1 folder=$2 JOURNAL_ORIGIN=$1 JOURNAL_SCREEN_KEY=$JOURNAL_TOKEN
    run_held_menu show_fetched_settings "$origin" "$folder" || :
}

# Reads the settings screen and shows it; while the journal does not answer, the offline screen offers to try again.
show_fetched_settings() {
    until fetch_screen "$1" "$JOURNAL_TOKEN" "$SETTINGS_SCREEN" "$2/screen.json" 20; do
        show_offline || return 0
    done
    run_screen "$2/screen.json" || :
}

main "$@"
