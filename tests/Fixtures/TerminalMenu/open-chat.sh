#!/bin/sh
# Opens the actual launcher in a linked folder.
set -u

main() {
    local folder=$1
    export JOURNAL_PROJECT_ROOT="$folder" JOURNAL_SERVER_FOLDER="$folder/.journal/journal.example"
    cd "$folder" || exit 1
    stty rows 26 cols 80
    if [ -n "${TERMINAL_MENU_PROGRAM:-}" ]; then
        set -- "$TERMINAL_MENU_PROGRAM"
    else
        set --
    fi
    exec sh "$JOURNAL_BUNDLE/launcher.sh" "$@"
}

main "$@"
