#!/bin/sh
# Runs the program in the journal's tmux window, keeps its exit status and closes the session when it ends.
# Usage: run-in-tmux.sh <folder> <session> <program> [arguments...]
set -u

main() {
    local folder=$1 session=$2 status
    shift 2
    status=$(run_program "$@")
    printf '%s' "$status" > "$folder/status"
    tmux kill-session -t "$session"
}

# A program a signal ended reports the status the shell gives it for that signal.
run_program() {
    "$@" > /dev/tty 2>&1 < /dev/tty
    printf '%s' "$?"
}

main "$@"
