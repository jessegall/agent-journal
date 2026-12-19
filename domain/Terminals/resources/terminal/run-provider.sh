#!/bin/sh
# Runs the program inside the terminal script made: writes that terminal down, applies the window size, keeps the exit status.
# Usage: run-provider.sh <folder> <program> [arguments...]
set -u

main() {
    local folder=$1 status
    shift
    record_terminal "$folder"
    apply_window_size "$folder"
    status=$(run_program "$@")
    printf '%s' "$status" > "$folder/status"
    exit "$status"
}

# The display resizes this terminal to pass the window size on.
record_terminal() {
    tty > "$1/tty"
    printf '%s' "$$" > "$1/wrapper"
}

apply_window_size() {
    local rows columns
    read -r rows columns < "$1/size"
    stty rows "$rows" columns "$columns"
}

# On a Mac the program keeps the terminal it was started on, as its kqueue cannot watch /dev/tty; its output goes to
# standard error, which is that terminal, so standard output carries only the status.
run_program() {
    case "$(uname -s)" in
        Darwin) "$@" >&2 ;;
        *) "$@" < /dev/tty > /dev/tty 2>&1 ;;
    esac
    printf '%s' "$?"
}

main "$@"
