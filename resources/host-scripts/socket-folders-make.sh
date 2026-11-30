#!/bin/sh
# Makes a session's socket folders: the executor's, which only the agent host's group reaches and never the driver,
# and the bridge's, where the agent host serves the driver's hooks and shell.
# Usage: socket-folders-make.sh <session folder>
set -eu

main() {
    local session="$1"
    make_folder "$session/executor" 10002:1000
    make_folder "$session/bridge" 10001:10001
}

make_folder() {
    mkdir -p -- "$1"
    chown "$2" -- "$1"
    chmod 0770 -- "$1"
}

main "$@"
