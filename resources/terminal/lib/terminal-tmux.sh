#!/bin/sh
# Shows a program and its settings as two windows of a tmux server of the journal's own; the switch key switches between them.
# Usage: terminal-tmux.sh <program> [arguments...]
set -u

SESSION=journal

main() {
    local folder socket status JOURNAL_SWITCH_SOCKET
    require_tmux || exit 1
    folder=$(make_private_folder)
    socket="$folder/tmux.sock"
    # Closing the terminal ends the program, as it does without the switch.
    trap 'stop_server "$socket" "$folder"; exit 129' HUP INT TERM
    # The program's hooks open the settings for /journal through this socket.
    JOURNAL_SWITCH_SOCKET=$socket
    export JOURNAL_SWITCH_SOCKET
    start_server "$socket" "$folder" "$@"
    add_second_screen "$socket" "$folder"
    bind_switch_keys "$socket"
    tmux -S "$socket" attach-session -t "$SESSION"
    status=$(exit_status_of "$folder")
    stop_server "$socket" "$folder"
    exit "$status"
}

# Without tmux the journal says so and the program is not started this way.
require_tmux() {
    if ! tmux -V > /dev/null 2>&1; then
        printf 'tmux is not installed. Install it, or open the settings with journal settings in another terminal.\n' >&2
        return 1
    fi
}

# Only the user may open the server's socket.
make_private_folder() {
    local folder
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal-tmux.XXXXXX")
    chmod 700 "$folder"
    printf '%s' "$folder"
}

# A server of the journal's own, with none of the user's configuration; the program's window keeps its status itself.
start_server() {
    local socket=$1 folder=$2 size wrapper
    shift 2
    size=$(stty size < /dev/tty)
    wrapper="$(dirname "$0")/../run-in-tmux.sh"
    tmux -S "$socket" -f /dev/null new-session -d -s "$SESSION" -n program -x "${size#* }" -y "${size% *}" sh "$wrapper" "$folder" "$SESSION" "$@"
    tmux -S "$socket" set-option -g status off
    tmux -S "$socket" set-option -g mouse off
    tmux -S "$socket" set-option -g focus-events on
    printf '%s' "$socket" > "$folder/socket"
}

# The settings of the run, shown again each time they are left.
add_second_screen() {
    tmux -S "$1" new-window -d -t "$SESSION" -n settings "sh $(dirname "$0")/../settings-screen.sh loop $1"
}

# The switch key switches between the two windows on every key table; the user's own tmux keeps its keys.
bind_switch_keys() {
    tmux -S "$1" bind-key -n "${JOURNAL_SWITCH_KEY:-F12}" if-shell -F '#{==:#{window_name},program}' 'select-window -t settings' 'select-window -t program'
}

# The program's exit status, which its window wrote when it ended; 0 when nothing was written.
exit_status_of() {
    if [ -s "$1/status" ]; then
        cat "$1/status"
    else
        printf '0'
    fi
}

stop_server() {
    tmux -S "$1" kill-server 2>/dev/null
    rm -rf "$2"
}

main "$@"
