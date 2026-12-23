#!/bin/sh
# Runs a process the journal started, with its output, its process group and its exit code in files the journal reads: the
# code is there also when the report of its end did not reach the journal.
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
    export JOURNAL_CODE_FILE="$file.code"
    export JOURNAL_COMMANDS_FOLDER="$2/commands"
    mkdir -p "$JOURNAL_COMMANDS_FOLDER"
    exec journal-command-executor "$process" sh -c "$3" > "$file.log" 2>&1 < /dev/null
}

main "$@"
