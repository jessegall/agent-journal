#!/bin/sh
# What the scripts that work in a project's repository share. It holds functions only.

# Git in the project's folder: as the agents' user, with nothing of this script's environment.
run_project_git() {
    $AGENT_RUNNER env -i PATH="$PATH" HOME=/nonexistent git --no-lazy-fetch -C "$REPOSITORY_FOLDER" \
        -c safe.directory="$REPOSITORY_FOLDER" -c core.fsmonitor=false -c core.hooksPath=/dev/null "$@"
}

has_commit() {
    run_project_git rev-parse --verify --quiet HEAD > /dev/null
}

find_branch() {
    run_project_git symbolic-ref --short HEAD
}
