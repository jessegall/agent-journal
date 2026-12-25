#!/bin/sh
# Pushes the commits of REPOSITORY_FOLDER to the new REPOSITORY on GIT_HOST, from a clean repository of its own without
#   hooks. The project's folder is only read, as the agents' user, which sees nothing of the login. A repository with no
#   commit yet has nothing to push.
set -eu

. "$(dirname "$0")/lib/project-git.sh"

main() {
    local remote="${GIT_HOST}/${REPOSITORY}.git" work branch
    has_commit || return 0
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX")
    branch=$(find_branch)
    export_commits "$branch" > "$work/commits.bundle"
    make_clean_repository "$work" "$branch"
    push_branch "$work/repository.git" "$remote" "$branch"
}

# The branch's commits as one file, which holds no settings and no hooks.
export_commits() {
    run_project_git bundle create --quiet - "refs/heads/$1"
}

make_clean_repository() {
    git init --quiet --bare "$1/repository.git"
    git -C "$1/repository.git" fetch --quiet "$1/commits.bundle" "refs/heads/$2:refs/heads/$2"
}

# Git asks the journal for the login, only here.
push_branch() {
    GIT_TERMINAL_PROMPT=0 git -C "$1" -c core.hooksPath=/dev/null -c credential.helper= \
        -c "credential.helper=$CREDENTIAL_HELPER" -c credential.useHttpPath=true \
        push --quiet "$2" "refs/heads/$3:refs/heads/$3"
}

main "$@"
