#!/bin/sh
# Shows a program run behind the terminal, and its settings in its place when the switch key is pressed; one loop reads
# every key.
# Usage: terminal-display.sh <program> [arguments...]
set -u

. "$(dirname "$0")/switch-key.sh"

SWITCH_KEY=$(switch_key_bytes "${JOURNAL_SWITCH_KEY:-F12}")
PASTE_START=$(printf '\033[200~')
PASTE_END=$(printf '\033[201~')

main() {
    local folder saved_mode program_pid status
    folder=$(make_private_folder)
    # The waiter beside the program leaves a waiting line here for the display to type.
    export JOURNAL_DISPLAY_FOLDER="$folder"
    saved_mode=$(stty -g < /dev/tty)
    trap 'restore_terminal "$saved_mode" "$folder"; exit 130' INT HUP TERM
    make_pipes "$folder"
    write_window_size "$folder"
    start_program "$folder" "$@"
    program_pid=$(cat "$folder/program")
    show_program "$folder"
    trap 'pass_window_size "$folder"' WINCH
    use_raw_keys
    read_keys "$folder" "$program_pid"
    status=$(exit_status_of "$folder")
    restore_terminal "$saved_mode" "$folder"
    exit "$status"
}

# Only the user may read the pipes and what the program wrote.
make_private_folder() {
    local folder
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal-display.XXXXXX")
    chmod 700 "$folder"
    printf '%s' "$folder"
}

make_pipes() {
    mkfifo -m 600 "$1/input" "$1/output"
}

write_window_size() {
    stty size < /dev/tty > "$1/size"
}

# The program runs under the system's script command, its input and output through the pipes.
start_program() {
    local folder=$1 wrapper
    shift
    wrapper="$(dirname "$0")/../run-provider.sh"
    exec 3<>"$folder/input"
    exec 4<>"$folder/output"

    case "$(uname -s)" in
        # The Mac's script refuses a named pipe as its input but takes a plain one, so cat hands the keys over.
        Darwin) cat <&3 | script -q /dev/null "$wrapper" "$folder" "$@" >&4 2>&1 & ;;
        *) script -q -e -f -E never -c "$(quote_command "$wrapper" "$folder" "$@")" /dev/null <&3 >&4 2>&1 & ;;
    esac

    printf '%s' "$!" > "$folder/program"
}

# One line of words, each quoted for the shell, for script -c.
quote_command() {
    local word line=''
    for word in "$@"; do
        line="$line '$(printf '%s' "$word" | sed "s/'/'\\\\''/g")'"
    done

    printf '%s' "$line"
}

# The program's output goes to the terminal while it is shown, after what it wrote while it was hidden.
show_program() {
    stop_output_reader "$1"
    if [ -f "$1/hidden.log" ]; then
        cat "$1/hidden.log" > /dev/tty
        rm -f "$1/hidden.log"
    fi
    cat <&4 > /dev/tty &
    printf '%s' "$!" > "$1/reader"
    redraw_program "$1"
}

# The program keeps writing while the second screen is shown; what it writes is kept in its log.
hide_program() {
    stop_output_reader "$1"
    cat <&4 >> "$1/hidden.log" &
    printf '%s' "$!" > "$1/reader"
}

stop_output_reader() {
    if [ -f "$1/reader" ]; then
        kill "$(cat "$1/reader")" 2>/dev/null
        wait "$(cat "$1/reader")" 2>/dev/null
        rm -f "$1/reader"
    fi
}

# A size one row larger and back makes the program draw its screen again.
redraw_program() {
    local inner rows columns
    inner=$(inner_terminal "$1") || return 0
    read -r rows columns < "$1/size"
    stty_of "$inner" rows "$((rows - 1))" columns "$columns"
    stty_of "$inner" rows "$rows" columns "$columns"
}

pass_window_size() {
    write_window_size "$1"
    redraw_program "$1"
}

# The terminal the program runs in, once the wrapper wrote it down.
inner_terminal() {
    [ -s "$1/tty" ] && cat "$1/tty"
}

stty_of() {
    local terminal=$1
    shift
    case "$(uname -s)" in
        Darwin) stty -f "$terminal" "$@" 2>/dev/null ;;
        *) stty -F "$terminal" "$@" 2>/dev/null ;;
    esac
}

# Each key arrives as it is typed; a read without one ends after half a second, so the loop sees that the program ended.
use_raw_keys() {
    stty raw -echo min 0 time 5 < /dev/tty
}

# Reads what is typed until the program ends and passes it on; the switch key shows the settings in its place until
# they are left.
# Large reads and the shell's own matching keep a long paste fast.
read_keys() {
    local folder=$1 program_pid=$2 is_pasting=no text typed
    while kill -0 "$program_pid" 2>/dev/null; do
        dd bs=65536 count=1 < /dev/tty > "$folder/chunk" 2>/dev/null || break
        if [ -s "$folder/chunk" ]; then
            text=$(cat "$folder/chunk")
            typed=$(find_typed_text "$text" "$is_pasting")
            is_pasting=$(paste_state "$text" "$is_pasting")
            keep_unsent_text "$folder"
            pass_to_program "$folder" "$typed"
        fi
        press_requested_escape "$folder"
        type_waiting_line "$folder"
        open_requested_settings "$folder"
        stop_disconnected_program "$folder" "$program_pid"
    done
}

# Stops the program once the waiter found the journal ended its chat, so the journal command can show why.
stop_disconnected_program() {
    [ -e "$1/disconnected" ] || return 0
    kill -TERM "$2" 2>/dev/null
}

# Keeps what was typed and not sent yet, and when the last key came.
keep_unsent_text() {
    touch "$1/unsent"
    jq -nj --rawfile kept "$1/unsent" --rawfile chunk "$1/chunk" -f "$(dirname "$0")/unsent-text.jq" > "$1/unsent.next"
    mv "$1/unsent.next" "$1/unsent"
    date +%s > "$1/last-key"
}

# Shows the settings when the hook left a request for them, as the switch key does.
open_requested_settings() {
    [ -e "$1/open-settings" ] || return 0
    rm -f "$1/open-settings"
    show_settings "$1"
}

# Presses Escape in the program once the waiter asks for it, as the user stopped its turn from the chat.
press_requested_escape() {
    [ -e "$1/interrupt" ] || return 0
    rm -f "$1/interrupt"
    printf '\033' >&3
}

# Types the line the waiter left once nobody typed for a moment: the unsent text goes, the line is sent with Enter
# after a pause (sooner reads as a paste), and the unsent text comes back.
type_waiting_line() {
    local folder=$1 unsent
    [ -s "$folder/wake-line" ] && is_quiet "$folder" || return 0
    unsent=$(cat "$folder/unsent" 2>/dev/null)
    erase_text "$unsent" >&3
    cat "$folder/wake-line" >&3
    sleep 0.2
    printf '\r' >&3
    printf '%s' "$unsent" >&3
    rm -f "$folder/wake-line"
}

is_quiet() {
    local last
    last=$(cat "$1/last-key" 2>/dev/null || printf '0')
    [ $(( $(date +%s) - last )) -ge 2 ]
}

# One Backspace for each character of the text.
erase_text() {
    local count
    count=$(printf '%s' "$1" | wc -m)
    while [ "$count" -gt 0 ]; do
        printf '\177'
        count=$(( count - 1 ))
    done
}

# The part of the chunk outside any paste: a paste's own text may hold the bytes of the switch key.
find_typed_text() {
    local text=$1 is_pasting=$2 typed=''
    while :; do
        case "$is_pasting:$text" in
            yes:*"$PASTE_END"*) text=${text#*"$PASTE_END"} is_pasting=no ;;
            yes:*) break ;;
            no:*"$PASTE_START"*) typed=$typed${text%%"$PASTE_START"*} text=${text#*"$PASTE_START"} is_pasting=yes ;;
            *) typed=$typed$text; break ;;
        esac
    done
    printf '%s' "$typed"
}

# Whether a paste is still open after the chunk.
paste_state() {
    local rest=${1##*"$PASTE_END"}
    case "$rest" in
        *"$PASTE_START"*) printf 'yes' ;;
        "$1") printf '%s' "$2" ;;
        *) printf 'no' ;;
    esac
}

# Passes the chunk on unchanged, unless the switch key was typed, which asks for the settings: the text typed before
# the key goes on first, the program keeps working, and the text typed after the key follows once they are left.
pass_to_program() {
    local folder=$1 typed=$2 text
    case "$typed" in
        *"$SWITCH_KEY"*)
            text=$(cat "$folder/chunk")
            printf '%s' "${text%%"$SWITCH_KEY"*}" >&3
            show_settings "$folder"
            printf '%s' "${text#*"$SWITCH_KEY"}" >&3
            return
            ;;
    esac

    cat "$folder/chunk" >&3
}

# Shows the settings in the program's place until they are left; the program keeps working behind them.
show_settings() {
    hide_program "$1"
    sh "$(dirname "$0")/../settings-screen.sh" < /dev/tty
    use_raw_keys
    show_program "$1"
}

# The program's exit status, as the wrapper kept it.
exit_status_of() {
    if [ -s "$1/status" ]; then
        cat "$1/status"
    else
        printf '0'
    fi
}

restore_terminal() {
    stop_output_reader "$2"
    stty "$1" < /dev/tty
    rm -rf "$2"
}

main "$@"
