#!/bin/sh
# Runs a named project command using the inputs from the terminal menu or a chat command.
set -eu

fail() {
    printf 'journal: %s\n' "$1" >&2
    exit 2
}

push_project() {
    local repository=$1 volume=$2 target=$3 attempt command
    case "$volume" in /*) ;; *) fail 'Enter the absolute path of the Journal volume.' ;; esac
    case "$repository" in https://*) ;; *) fail 'Enter the HTTPS address of a public Git repository.' ;; esac
    attempt=$(date +%s)
    if [ -z "$target" ]; then
        exec sh "$JOURNAL_BUNDLE/host/project-push.sh" "$volume" "$repository" "$attempt"
    fi

    case "$target" in -*|*[!A-Za-z0-9._@-]*) fail 'Enter an SSH host or user@host.' ;; esac
    command=$(jq -nr --args '$ARGS.positional | map(@sh) | join(" ")' -- sh -s -- "$volume" "$repository" "$attempt")
    exec ssh "$target" "$command" < "$JOURNAL_BUNDLE/host/project-push.sh"
}

main() {
    case "${1:-}" in
        push)
            [ "$#" -eq 4 ] || fail 'Usage: journal tools push REPOSITORY VOLUME SSH-HOST (empty for a mounted volume).'
            push_project "$2" "$3" "$4"
            ;;
        *) fail 'Choose push.' ;;
    esac
}

main "$@"
