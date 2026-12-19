#!/bin/sh
# Journal project launcher. Finds the nearest linked project from the current folder.
set -u

# Runs the linked project script of the nearest folder that has one.
run_nearest_project() {
    local folder script
    folder=$(pwd -P) || exit 1
    while :; do
        script="${folder%/}/.journal/journal"
        if [ -f "$script" ] && [ ! -L "$script" ]; then
            exec sh "$script" "$@"
        fi
        [ "$folder" != / ] || break
        folder=${folder%/*}
        [ -n "$folder" ] || folder=/
    done
}

# Says how to link a folder: on the installed client's screen when a user is at the terminal, else in one line.
tell_not_connected() (
    local clients commit values
    clients="${XDG_DATA_HOME:-$HOME/.local/share}/journal"
    commit=$(cat "$clients/current" 2> /dev/null) || commit=
    JOURNAL_BUNDLE="$clients/$commit"
    if [ -n "$commit" ] && [ -f "$JOURNAL_BUNDLE/lib/menu.sh" ] && ( : < /dev/tty ) 2> /dev/null; then
        export JOURNAL_BUNDLE
        . "$JOURNAL_BUNDLE/lib/menu.sh"
        values=$(mktemp) || exit 1
        jq -n --arg folder "$(basename "$(pwd -P)")" '{folder: $folder}' > "$values"
        run_one_screen "$JOURNAL_BUNDLE/offline/folder-not-connected.json" "$values" < /dev/tty > /dev/null 2> /dev/tty || :
        rm -f -- "$values"
        exit 0
    fi
    # A text before the journal's files are on this machine, so no texts file can hold it.
    printf '%s\n' 'journal: this folder is not linked to a journal; paste its line from the Projects page here.' >&2
)

main() {
    run_nearest_project "$@"
    tell_not_connected
    exit 1
}

main "$@"
