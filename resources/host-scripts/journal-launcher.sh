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

main() {
    run_nearest_project "$@"
    printf '%s\n' 'journal: this folder is not linked to a journal; paste its line from the Projects page here.' >&2
    exit 1
}

main "$@"
