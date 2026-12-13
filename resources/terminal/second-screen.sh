#!/bin/sh
# The second screen of the trial: a few rows of settings, and b going back to the program window.
set -u

main() {
    draw_settings
    wait_for_back
}

draw_settings() {
    printf '\033[2J\033[HJournal settings\n\n  Model      sonnet\n  Account    personal\n\nF12 or b goes back to the program.\n'
}

wait_for_back() {
    local key
    while IFS= read -r key; do
        if [ "$key" = b ]; then
            tmux select-window -t program
        fi
    done
}

main "$@"
