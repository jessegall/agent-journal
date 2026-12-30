#!/bin/sh
# Journal project launcher: the journal command, and the Journal linked project script in a linked folder's .journal. It
# only runs the journal's client installed on this machine, never a file of the folder it is typed in.
set +x
set -u

main() {
    local client machine="${XDG_CONFIG_HOME:-$HOME/.config}/journal/connect"
    if [ "${1:-}" = connect ] && [ -f "$machine/connect-window.sh" ]; then
        exec sh "$machine/connect-window.sh" "$machine/machine.json"
    fi
    if [ -x "${0%/*}/journal-4" ] && is_in_version_4_project; then
        exec "${0%/*}/journal-4" "$@"
    fi
    if ! client=$(find_client); then
        if [ "$#" -eq 0 ] && [ -f "$machine/connect-window.sh" ]; then
            exec sh "$machine/connect-window.sh" "$machine/machine.json" --home
        fi
        stop_uninstalled
    fi
    JOURNAL_BUNDLE=$client
    JOURNAL_START_FOLDER=$(find_start_folder "$0") || exit 1
    export JOURNAL_BUNDLE JOURNAL_START_FOLDER
    exec sh "$client/project-command.sh" "$@"
}

# Whether the nearest folder with a .journal holds a project of version 4 alone. Only the command of version 4 the user
# installed on this machine starts it.
is_in_version_4_project() {
    local folder
    folder=$(pwd -P)
    while [ ! -d "${folder%/}/.journal" ]; do
        [ -n "$folder" ] && [ "$folder" != / ] || return 1
        folder=${folder%/*}
    done
    [ -f "$folder/.journal/src/journal.sh" ] && ! grep -q 'Journal linked project script' "$folder/.journal/journal" 2> /dev/null
}

# The client current names, or else another one on this machine: an older journal's client lacks the project command.
find_client() {
    local clients folder
    clients="${XDG_DATA_HOME:-$HOME/.local/share}/journal"
    for folder in "$clients/$(cat "$clients/current" 2> /dev/null)" "$clients"/*; do
        case "${folder##*/}" in *[!0-9a-f]* | '') continue ;; esac
        [ -f "$folder/project-command.sh" ] || continue
        printf '%s\n' "$folder"
        return 0
    done
    return 1
}

# The folder it starts looking in: the linked one when it runs from that folder's .journal, else the one it is typed in.
find_start_folder() {
    case "$1" in
        .journal/journal) pwd -P ;;
        */.journal/journal) cd -P "${1%/.journal/journal}/" && pwd -P ;;
        *) pwd -P ;;
    esac
}

stop_uninstalled() {
    # A text before the journal's files are on this machine, so no texts file can hold it.
    printf '%s\n' "journal: the journal's files are not installed on this machine; paste a project's link line from its page here." >&2
    exit 1
}

main "$@"
