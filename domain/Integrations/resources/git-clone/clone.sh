#!/bin/sh
# Clones REPOSITORY from GIT_HOST into the empty CLONE_FOLDER at COMMIT on BRANCH; Git asks the journal for the login.
#   Exits 3 when COMMIT is gone or not what the folder holds, 4 when the repository needs Git LFS or submodules from elsewhere.
set -eu

main() {
    export GIT_TERMINAL_PROMPT=0 GIT_COMMITTER_NAME=Journal GIT_COMMITTER_EMAIL=journal@localhost
    require_empty_folder
    clone_repository
    switch_to_commit
    confirm_checkout
    require_whole_repository
    hand_folder_to_agents
}

# A clone never mixes with or replaces what is already there.
require_empty_folder() {
    [ -z "$(ls -A "$CLONE_FOLDER")" ] && return 0
    echo "The folder $CLONE_FOLDER is not empty." >&2
    exit 1
}

# Git finds the credential script only through a setting of this one command, so nothing of it is written into the clone.
clone_repository() {
    git -c credential.helper= -c "credential.helper=$CREDENTIAL_HELPER" -c credential.useHttpPath=true \
        clone --quiet --no-checkout "${GIT_HOST}/${REPOSITORY}.git" "$CLONE_FOLDER"
}

# The files are those of the commit the preview showed, on a branch of the name it showed.
switch_to_commit() {
    git -C "$CLONE_FOLDER" checkout --quiet -B "$BRANCH" "$COMMIT" 2> /dev/null && return 0
    echo "The commit $COMMIT is no longer in $REPOSITORY." >&2
    exit 3
}

# The folder is only passed on when it holds exactly the commit and branch the preview showed.
confirm_checkout() {
    [ "$(git -C "$CLONE_FOLDER" rev-parse HEAD)" = "$COMMIT" ] \
        && [ "$(git -C "$CLONE_FOLDER" branch --show-current)" = "$BRANCH" ] && return 0
    echo "The folder does not hold $COMMIT on $BRANCH." >&2
    exit 3
}

# A clone that lacks files kept by Git LFS or in submodules elsewhere does not pass for a whole one.
require_whole_repository() {
    if [ -f "$CLONE_FOLDER/.gitmodules" ] || grep -qs 'filter=lfs' "$CLONE_FOLDER/.gitattributes"; then
        echo "$REPOSITORY needs Git LFS or submodules from elsewhere." >&2
        exit 4
    fi
}

hand_folder_to_agents() {
    chown -R "$AGENT_OWNER" "$CLONE_FOLDER"
}

main "$@"
