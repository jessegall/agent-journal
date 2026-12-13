#!/bin/sh
# Shows a program and a second screen as two windows of a tmux server of the journal's own; F12 switches, b goes back.
# Usage: terminal-tmux.sh <program> [arguments...]
set -u

SESSION=journal

main() {
    local folder socket status
    require_tmux || exit 1
    folder=$(make_private_folder)
    socket="$folder/tmux.sock"
    # Closing the terminal ends the program, as it does without the switch.
    trap 'stop_server "$socket" "$folder"; exit 129' HUP INT TERM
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

# A server of the journal's own, with none of the user's configuration, that keeps a finished program's status.
start_server() {
    local socket=$1 folder=$2 size
    shift 2
    size=$(stty size < /dev/tty)
    tmux -S "$socket" -f /dev/null new-session -d -s "$SESSION" -n program -x "${size#* }" -y "${size% *}" "$@"
    tmux -S "$socket" set-option -g status off
    tmux -S "$socket" set-option -g remain-on-exit on
    tmux -S "$socket" set-option -g mouse off
    tmux -S "$socket" set-hook -g pane-died "run-shell 'printf %s:%s \"#{pane_dead_status}\" \"#{pane_dead_signal}\" > $folder/status' ; kill-session -t $SESSION"
    printf '%s' "$socket" > "$folder/socket"
}

add_second_screen() {
    tmux -S "$1" new-window -d -t "$SESSION" -n settings "sh $(dirname "$0")/../second-screen.sh"
}

# F12 switches between the two windows on every key table; the user's own tmux keeps its keys.
bind_switch_keys() {
    tmux -S "$1" bind-key -n F12 if-shell -F '#{==:#{window_name},program}' 'select-window -t settings' 'select-window -t program'
}

# The program's exit status, which the pane-died hook wrote before it closed the session: 128 and the signal for a
# program a signal ended, as a shell reports it; 0 when nothing was written.
exit_status_of() {
    local status signal
    IFS=: read -r status signal < "$1/status" 2>/dev/null
    if [ -n "${signal:-}" ]; then
        printf '%s' "$((128 + $(signal_number "$signal")))"
        return
    fi
    printf '%s' "${status:-0}"
}

# The number of a signal tmux names, such as term; 127 for a name not in the list, so the status still shows a signal.
signal_number() {
    case "$1" in
        hup) printf 1 ;;
        int) printf 2 ;;
        quit) printf 3 ;;
        abrt) printf 6 ;;
        kill) printf 9 ;;
        segv) printf 11 ;;
        pipe) printf 13 ;;
        term) printf 15 ;;
        *) printf 127 ;;
    esac
}

stop_server() {
    tmux -S "$1" kill-server 2>/dev/null
    rm -rf "$2"
}

main "$@"
