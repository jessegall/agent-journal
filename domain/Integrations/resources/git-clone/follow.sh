#!/bin/sh
# Makes REPOSITORY on GIT_HOST the origin of the repository in REPOSITORY_FOLDER, once its branch was pushed there. It
#   has no login.
set -eu

. "$(dirname "$0")/lib/project-git.sh"

main() {
    local branch
    set_origin "${GIT_HOST}/${REPOSITORY}.git"
    has_commit || return 0
    branch=$(find_branch)
    follow_origin "$branch"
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

main "$@"
