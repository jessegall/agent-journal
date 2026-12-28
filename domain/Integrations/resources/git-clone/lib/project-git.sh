#!/bin/sh
# What the scripts that work in a project's repository share. It holds functions only.

# Git in the project's folder: as the agents' user, with nothing of this script's environment. It gets a name for what it
# writes down, as it would look up that of the machine, and wait seconds where there is no network.
run_project_git() {
    $AGENT_RUNNER env -i PATH="$PATH" HOME=/nonexistent \
        GIT_COMMITTER_NAME=Journal GIT_COMMITTER_EMAIL=journal@localhost git --no-lazy-fetch -C "$REPOSITORY_FOLDER" \
        -c safe.directory="$REPOSITORY_FOLDER" -c core.fsmonitor=false -c core.hooksPath=/dev/null "$@"
}

has_commit() {
    run_project_git rev-parse --verify --quiet HEAD > /dev/null
}

find_branch() {
    run_project_git symbolic-ref --short HEAD
}
