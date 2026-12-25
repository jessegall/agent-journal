#!/bin/sh
# Runs a process the journal started, with its output, its process group, its processor time, the most memory it held and
# its exit code in files the journal reads: the code is there also when the report of its end did not reach the journal.
#   setsid --wait journal-process <process id> <folder> <command>   (JOURNAL_TOKEN in the environment)
set -eu

JOURNAL_BUNDLE=${JOURNAL_BUNDLE:-/usr/local/share/journal}
# The seconds between two readings of the processor time.
TIMES_SECONDS=${JOURNAL_TIMES_SECONDS:-60}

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
    . "$JOURNAL_BUNDLE/lib/end-programs.sh"
    . "$JOURNAL_BUNDLE/lib/container-programs.sh"
    . "$JOURNAL_BUNDLE/lib/command-times.sh"
    . "$JOURNAL_BUNDLE/lib/command-memory.sh"
    keep_time "$process" "$file" > /dev/null 2>&1 < /dev/null &
    (set +e && keep_most_memory "$JOURNAL_COMMANDS_FOLDER" "$process" "$$" "$file.memory") > /dev/null 2>&1 < /dev/null &
    exec journal-command-executor "$process" sh -c "$3" > "$file.log" 2>&1 < /dev/null
}

# Keeps the time in hundredths of a second in a file while the process runs, and no file while it cannot be known.
keep_time() {
    local used
    # The shell that started this one became the process.
    while sleep "$TIMES_SECONDS" && kill -0 "$$"; do
        if used=$(print_used_by_command "$JOURNAL_COMMANDS_FOLDER" "$1"); then
            printf '%s\n' "$used" > "$2.used"
        else
            rm -f -- "$2.used"
        fi
    done
    rm -f -- "$2.used"
}

main "$@"
