#!/bin/sh
# Shows the settings of the running conversation over its program until Esc or F12; an item opens its list, and the
# option chosen is kept for the conversation's agent. With loop and a tmux socket it shows them again each time.
# Usage: settings-screen.sh [loop <tmux socket>]
set -u

. "$JOURNAL_BUNDLE/lib/menu.sh"
. "$JOURNAL_BUNDLE/lib/screen-requests.sh"

SETTINGS_SCREEN=/terminal/menus/v1/settings

main() {
    local origin folder
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE") || exit 1
    folder=$(mktemp -d) || exit 1
    if [ "${1:-}" = loop ]; then
        show_again "$origin" "$folder" "$2"
    else
        show_settings "$origin" "$folder"
    fi
    rm -rf -- "$folder"
}

# In the journal's tmux, leaving the settings goes back to the program's window, and they are ready for the next F12.
show_again() {
    while :; do
        show_settings "$1" "$2"
        tmux -S "$3" select-window -t program
    done
}

# The settings screen the journal sends for this run, until it is left.
show_settings() {
    local origin=$1 folder=$2 JOURNAL_ORIGIN=$1 JOURNAL_SCREEN_KEY=$JOURNAL_TOKEN
    menu_held show_fetched_settings "$origin" "$folder" || :
}

# Reads the settings screen and shows it, or the offline screen when the journal does not answer.
show_fetched_settings() {
    if ! fetch_screen "$1" "$JOURNAL_TOKEN" "$SETTINGS_SCREEN" "$2/screen.json" 20; then
        tell_unreachable
        return 0
    fi
    screen_act "$2/screen.json" || :
}


# Without an answer from the journal the settings cannot be shown: the library's offline screen says so, and any key
# goes back to the program.
tell_unreachable() {
    local values
    values=$(mktemp) || return 0
    jq -n --arg journal "${JOURNAL_SERVER_FOLDER##*/}" --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" \
        '{journal: $journal, project: $project}' > "$values"
    screen_run "$JOURNAL_BUNDLE/offline/journal-offline.json" "$values" < /dev/tty > /dev/null 2> /dev/tty || :
    rm -f -- "$values"
}

main "$@"
