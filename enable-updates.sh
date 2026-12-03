#!/bin/sh
# Turns on automatic updates for the installation in the folder this runs in: its updater follows the branch.
#   curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/enable-updates.sh | sh
set -eu

main() {
    local branch
    branch=${JOURNAL_BRANCH:-version-6}

    require_installation
    . scripts/lib/settings.sh
    write_settings "$(pwd)" "$branch"
    start_updater
    echo "Updates are on: the journal follows $branch. Follow them with docker compose logs -f updater."
}

# Only an installation folder holds the .env and the compose file the updater needs.
require_installation() {
    [ -f .env ] && [ -f compose.yaml ] || fail "Run this in the journal's installation folder, the one that holds .env."
    command -v docker >/dev/null 2>&1 || fail "Docker is needed to run the updater."
}

write_settings() {
    set_setting JOURNAL_ROOT "$1"
    set_setting JOURNAL_BRANCH "$2"
}

start_updater() {
    docker compose --profile updater up -d --build updater
}

fail() {
    echo "$1" >&2
    exit 1
}

main "$@"
