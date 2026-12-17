#!/bin/sh
# Pushes the repository in REPOSITORY_FOLDER to the new REPOSITORY on GIT_HOST as its origin; Git asks the journal for the
#   login. A repository with no commit yet only gets its origin.
set -eu

main() {
    export GIT_TERMINAL_PROMPT=0
    trust_folder
    set_origin
    push_branch
    hand_folder_to_agents
}

# The folder belongs to the agents' user; this Git may still work in it.
trust_folder() {
    git config --global --add safe.directory "$REPOSITORY_FOLDER"
}

# The repository's origin is the new remote, with no login in it.
set_origin() {
    local remote="${GIT_HOST}/${REPOSITORY}.git"
    git -C "$REPOSITORY_FOLDER" remote remove origin 2> /dev/null || :
    git -C "$REPOSITORY_FOLDER" remote add origin "$remote"
}

# The current branch goes to origin and follows it; nothing goes before the first commit.
push_branch() {
    git -C "$REPOSITORY_FOLDER" rev-parse --verify --quiet HEAD > /dev/null || return 0
    git -C "$REPOSITORY_FOLDER" -c credential.helper= -c "credential.helper=$CREDENTIAL_HELPER" \
        -c credential.useHttpPath=true push --quiet --set-upstream origin HEAD
}

hand_folder_to_agents() {
    chown -R "$AGENT_OWNER" "$REPOSITORY_FOLDER/.git"
}

main "$@"
