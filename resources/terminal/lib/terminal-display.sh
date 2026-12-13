#!/bin/sh
# Shows a program run behind the terminal, and a second screen in its place while F12 is pressed; one loop reads every key.
# Usage: terminal-display.sh <program> [arguments...]
set -u

FUNCTION_KEY=$(printf '\033[24~')
PASTE_START=$(printf '\033[200~')
PASTE_END=$(printf '\033[201~')

main() {
    local folder saved_mode program_pid status
    folder=$(make_private_folder)
    saved_mode=$(stty -g < /dev/tty)
    trap 'restore_terminal "$saved_mode" "$folder"; exit 130' INT HUP TERM
    make_pipes "$folder"
    write_window_size "$folder"
    start_program "$folder" "$@"
    program_pid=$(cat "$folder/program")
    show_program "$folder"
    trap 'pass_window_size "$folder"' WINCH
    stty raw -echo min 1 time 0 < /dev/tty
    watch_program_end "$program_pid" "$$" &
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
        Darwin) script -q /dev/null "$wrapper" "$folder" "$@" <&3 >&4 2>&1 & ;;
        *) script -q -e -f -E never -c "$(quoted_command "$wrapper" "$folder" "$@")" /dev/null <&3 >&4 2>&1 & ;;
    esac

    printf '%s' "$!" > "$folder/program"
}

# One line of words, each quoted for the shell, for script -c.
quoted_command() {
    local word line=''
    for word in "$@"; do
        line="$line '$(printf '%s' "$word" | sed "s/'/'\\\\''/g")'"
    done

    printf '%s' "$line"
}

# The program's output goes to the terminal while it is shown.
show_program() {
    stop_output_reader "$1"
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

# Reads what is typed until the program ends: to the program, or to the second screen while it is shown. Large reads
# and the shell's own matching keep a long paste fast.
read_keys() {
    local folder=$1 program_pid=$2 is_pasting=no screen=program text
    while kill -0 "$program_pid" 2>/dev/null; do
        dd bs=65536 count=1 < /dev/tty > "$folder/chunk" 2>/dev/null || break
        text=$(cat "$folder/chunk")
        is_pasting=$(paste_state "$text" "$is_pasting")

        if [ "$screen" = program ]; then
            screen=$(pass_to_program "$folder" "$text" "$is_pasting")
        else
            screen=$(answer_second_screen "$folder" "$text")
        fi
    done
}

# Whether a paste is still open after the chunk: a paste's own text may hold the bytes of F12.
paste_state() {
    case "$1" in
        *"$PASTE_END"*) printf 'no' ;;
        *"$PASTE_START"*) printf 'yes' ;;
        *) printf '%s' "$2" ;;
    esac
}

# Passes the keys on unchanged, unless F12 outside a paste asks for the second screen; prints the screen shown after.
pass_to_program() {
    local folder=$1 text=$2 is_pasting=$3
    case "$is_pasting:$text" in
        no:*"$FUNCTION_KEY"*)
            hide_program "$folder"
            draw_second_screen
            printf 'second'
            return
            ;;
    esac

    cat "$folder/chunk" >&3
    printf 'program'
}

# On the second screen, F12 or b goes back to the program; every other key stays here. Prints the screen shown after.
answer_second_screen() {
    local folder=$1 text=$2
    case "$text" in
        *"$FUNCTION_KEY"* | b)
            printf '\033[?1049l' > /dev/tty
            show_program "$folder"
            printf 'program'
            return
            ;;
    esac

    printf 'second'
}

draw_second_screen() {
    printf '\033[?1049h\033[2J\033[H' > /dev/tty
    printf 'Journal settings\r\n\r\n  Model      sonnet\r\n  Account    personal\r\n\r\nF12 or b goes back to the program.\r\n' > /dev/tty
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
    printf '\033[?1049l' > /dev/tty
    rm -rf "$2"
}

main "$@"
