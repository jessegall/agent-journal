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
    local origin=$1 folder=$2 answer item
    if ! fetch_screen "$origin" "$JOURNAL_TOKEN" "$SETTINGS_SCREEN" "$folder/screen.json" 20; then
        tell_unreachable
        return 0
    fi
    while answer=$(screen_run "$folder/screen.json" < /dev/tty 2> /dev/tty); do
        item=$(printf '%s\n' "$answer" | jq -r '.key // ""')
        case "$item" in
            account | model | effort) choose_setting "$origin" "$folder" "$item" ;;
            *) return 0 ;;
        esac
    done
}

# The item's list is shown; the option chosen is kept, and the settings come back with it.
choose_setting() {
    local origin=$1 folder=$2 item=$3 answer option
    post_choice "$origin" "$JOURNAL_TOKEN" "$SETTINGS_SCREEN" settings "$item" "$folder/screen.json" "$folder/list.json" ||
        return 0
    answer=$(screen_run "$folder/list.json" < /dev/tty 2> /dev/tty) || return 0
    option=$(printf '%s\n' "$answer" | jq -r '.key // ""')
    post_choice "$origin" "$JOURNAL_TOKEN" "$SETTINGS_SCREEN" start-choice "$option" "$folder/list.json" "$folder/next.json" ||
        return 0
    mv "$folder/next.json" "$folder/screen.json"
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
