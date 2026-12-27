#!/bin/sh
# Makes REPOSITORY on GIT_HOST the origin of the repository in REPOSITORY_FOLDER, once its branch was pushed there. It
#   has no login.
set -eu

. "$(dirname "$0")/lib/project-git.sh"

main() {
    local branch config
    set_origin "${GIT_HOST}/${REPOSITORY}.git"
    has_commit && branch=$(find_branch) || branch=
    [ -z "$branch" ] || follow_origin "$branch"
    for config in "$REPOSITORY_FOLDER"/.git/journal/agents/*/config; do
        [ ! -f "$config" ] || copy_origin "$config" "$branch"
    done
}

# The repository's origin is the new remote, with no login in it.
set_origin() {
    run_project_git remote remove origin 2> /dev/null || :
    run_project_git remote add origin "$1"
}

# The branch in the project's folder follows the one just pushed.
follow_origin() {
    run_project_git update-ref "refs/remotes/origin/$1" "refs/heads/$1"
    run_project_git branch --quiet --set-upstream-to="origin/$1" "$1"
}

# Each agent that works in the folder has Git settings of its own, which get the origin and the branch too.
copy_origin() {
    local name
    for name in remote.origin.url remote.origin.fetch ${2:+"branch.$2.remote" "branch.$2.merge"}; do
        run_project_git config --file "$1" --replace-all "$name" "$(run_project_git config --get "$name")"
    done
}

main "$@"
