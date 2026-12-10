#!/bin/sh
# Clones REPOSITORY from GitHub into the empty folder /clone with the token GITHUB_TOKEN, then hands it to the agents.
set -eu

main() {
    require_empty_folder
    clone_repository
    hand_folder_to_agents
}

# A clone never mixes with or replaces what is already there.
require_empty_folder() {
    [ -z "$(ls -A /clone)" ] && return 0
    echo "The folder /clone is not empty." >&2
    exit 1
}

# The token reaches Git as a header through its environment, never in an argument or in the repository's settings.
clone_repository() {
    local header
    header=$(printf 'x-access-token:%s' "$GITHUB_TOKEN" | base64 | tr -d '\n')
    export GIT_TERMINAL_PROMPT=0 GIT_CONFIG_COUNT=1 GIT_CONFIG_KEY_0=http.extraHeader
    export GIT_CONFIG_VALUE_0="Authorization: Basic ${header}"
    git clone --quiet "https://github.com/${REPOSITORY}.git" /clone
}

hand_folder_to_agents() {
    chown -R "$AGENT_OWNER" /clone
}

main "$@"
