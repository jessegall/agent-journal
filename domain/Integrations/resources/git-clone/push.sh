#!/bin/sh
# Pushes the commits of REPOSITORY_FOLDER to the new REPOSITORY on GIT_HOST, from a clean repository of its own without
#   hooks. Everything that runs in the project's folder runs as the agents' user, which sees nothing of the login.
#   A repository with no commit yet only gets its origin.
set -eu

main() {
    local remote="${GIT_HOST}/${REPOSITORY}.git" work branch
    work=$(mktemp -d)
    set_origin "$remote"
    has_commit || return 0
    branch=$(find_branch)
    export_commits "$branch" > "$work/commits.bundle"
    make_clean_repository "$work" "$branch"
    push_branch "$work/repository.git" "$remote" "$branch"
    follow_origin "$branch"
}

# Git in the project's folder: as the agents' user, with nothing of this script's environment.
run_project_git() {
    $AGENT_RUNNER env -i PATH="$PATH" HOME=/nonexistent git --no-lazy-fetch -C "$REPOSITORY_FOLDER" \
        -c safe.directory="$REPOSITORY_FOLDER" -c core.fsmonitor=false -c core.hooksPath=/dev/null "$@"
}

# The repository's origin is the new remote, with no login in it.
set_origin() {
    run_project_git remote remove origin 2> /dev/null || :
    run_project_git remote add origin "$1"
}

has_commit() {
    run_project_git rev-parse --verify --quiet HEAD > /dev/null
}

find_branch() {
    run_project_git symbolic-ref --short HEAD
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

# The branch in the project's folder follows the one just pushed.
follow_origin() {
    run_project_git update-ref "refs/remotes/origin/$1" "refs/heads/$1"
    run_project_git branch --quiet --set-upstream-to="origin/$1" "$1"
}

main "$@"
