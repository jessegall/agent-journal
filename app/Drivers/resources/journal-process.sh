#!/bin/sh
# Runs a process the journal started, with its output and its process group in files the journal reads.
#   setsid --wait journal-process <process id> <folder> <command>   (JOURNAL_TOKEN in the environment)
set -eu

main() {
    local file process
    process=$1
    file="$2/$process"
    mkdir -p "$2"
    # setsid started this shell as the first process of a new group, so its id is the group's.
    echo "$$" > "$file.group"
    export JOURNAL_PROCESS="$process"
    exec journal-command-executor "$process" bash -c "$3" > "$file.log" 2>&1 < /dev/null
}

main "$@"
