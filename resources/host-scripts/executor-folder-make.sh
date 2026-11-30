#!/bin/sh
# Makes a session's executor socket folder, which its container binds over /run/journal-exec: the executor's user and
# the agent host's group alone reach it, so the driver never reaches the executor.
# Usage: executor-folder-make.sh <executor folder>
set -eu

main() {
    local folder="$1"
    mkdir -p -- "$folder"
    chown 10002:1000 -- "$folder"
    chmod 0770 -- "$folder"
}

main "$@"
