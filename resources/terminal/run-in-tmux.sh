#!/bin/sh
# Runs the program in the journal's tmux window, keeps its exit status and closes the session when it ends.
# Usage: run-in-tmux.sh <folder> <session> <program> [arguments...]
set -u

main() {
    local folder=$1 session=$2 status
    shift 2
    run_program "$@"
    status=$?
    printf '%s' "$status" > "$folder/status"
    tmux kill-session -t "$session"
}

# The program keeps the window's own terminal: a reopened /dev/tty cannot be watched on macOS. A program a signal
# ended reports the status the shell gives it for that signal.
run_program() {
    "$@"
}

main "$@"
