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

clone_workspace() {
    local repository=$1 revision=$2 branch=$3 name=$4 folder argument
    case "$name" in ''|.|..|*[!A-Za-z0-9._-]*) fail 'Enter a new workspace folder name.' ;; esac
    for argument in "$repository" "$revision" "$branch"; do
        case "$argument" in ''|-*) fail 'Enter a repository, revision and branch.' ;; esac
    done
    folder="$JOURNAL_PROJECT_ROOT/$name"
    mkdir "$folder" || fail 'The workspace folder already exists or could not be made.'
    if sh "$JOURNAL_BUNDLE/host/workspace-clone.sh" "$repository" "$revision" "$branch" "$folder" </dev/null; then
        printf 'Workspace cloned to %s\n' "$folder"
        return
    fi
    rmdir "$folder" || :
    exit 1
}

main() {
    case "${1:-}" in
        push)
            [ "$#" -eq 4 ] || fail 'Usage: journal tools push REPOSITORY VOLUME SSH-HOST (empty for a mounted volume).'
            push_project "$2" "$3" "$4"
            ;;
        clone)
            [ "$#" -eq 5 ] || fail 'Usage: journal tools clone REPOSITORY REVISION BRANCH FOLDER.'
            clone_workspace "$2" "$3" "$4" "$5"
            ;;
        worktree)
            [ "$#" -eq 3 ] || fail 'Usage: journal tools worktree ENVIRONMENT AGENT.'
            exec sh "$JOURNAL_BUNDLE/host/workspace-worktree.sh" "$JOURNAL_PROJECT_ROOT" "$2" "$3"
            ;;
        *) fail 'Choose push, clone or worktree.' ;;
    esac
}

main "$@"
