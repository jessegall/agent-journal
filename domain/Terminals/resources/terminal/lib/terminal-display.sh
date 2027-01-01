#!/bin/sh
# Shows a driver run behind the terminal, with its settings at the switch key; one loop reads every key and goes on
# with a newer client, while a watch signals it. Usage: terminal-display.sh <driver> [arguments...], or
# terminal-display.sh --go-on <folder> <driver process> <terminal mode>.
set -u

. "$(dirname "$0")/switch-key.sh"
. "$(dirname "$0")/start-screens.sh"
. "$(dirname "$0")/digest.sh"
. "$(dirname "$0")/menu-navigator.sh"

SWITCH_KEY=$(switch_key_bytes "${JOURNAL_SWITCH_KEY:-F12}")
# So many reads without a key within one second are of a terminal that is gone: they come back at once.
EMPTY_READS_OF_LOST_TERMINAL=6
PASTE_START=$(printf '\033[200~')
PASTE_END=$(printf '\033[201~')
ESCAPE_KEY=$(printf '\033')
CANCEL_KEY=$(printf '\003')
# The seconds a typed line stands before each further Enter, and last before the chat says that it was not taken.
ENTER_WAITS=${JOURNAL_ENTER_WAITS:-2 4 8 16 4}
ENTER_PRESSES=4


main() {
    if [ "$1" = --go-on ]; then
        shift
        go_on "$@"
    else
        start_display "$@"
    fi
}

start_display() {
    local folder saved_mode
    folder=$(make_private_folder)
    # The waiter beside the driver leaves a waiting line here for the display to type.
    export JOURNAL_DISPLAY_FOLDER="$folder"
    # Says that this display types the settings chosen in the journal, as one of an older client does not.
    export JOURNAL_DISPLAY_TYPES_SETTINGS=yes
    # Says that this display can ask the user whether the terminal updates by itself.
    export JOURNAL_DISPLAY_ASKS_UPDATES=yes
    # Says that this display notifies the journal when it shows that question.
    export JOURNAL_DISPLAY_TELLS_QUESTION=yes
    saved_mode=$(stty -g < /dev/tty)
    trap_ends "$folder" "$saved_mode"
    make_pipes "$folder"
    write_window_size "$folder"
    name_client "$folder"
    start_driver "$folder" "$@"
    [ -z "${JOURNAL_SCREEN_DRIVER:-}" ] || : > "$folder/watching"
    show_driver "$folder"
    start_screen_watch "$folder"
    show_until_end "$folder" "$(cat "$folder/driver")" "$saved_mode"
}

# Watches the screens of the driver, with what its table knows of them: start_screen_watch <folder>
start_screen_watch() {
    SCREEN_MENUS="${JOURNAL_BUNDLE:-}/screens/${JOURNAL_SCREEN_DRIVER:-}.json"
    SCREEN_WATCH=''
    [ -e "$1/watching" ] || return 0
    watch_screen "$1" "$(cat "$1/driver")" < /dev/null > /dev/null 2>&1 4>&- &
    SCREEN_WATCH=$!
}

# Has the driver draw a screen that has stood still, and looks at it beside the loop: look_after_quiet <folder>
look_after_quiet() {
    [ -e "$1/stood" ] || return 0
    rm -f -- "$1/stood"
    SCREEN_MENUS="${JOURNAL_BUNDLE:-}/screens/${JOURNAL_SCREEN_DRIVER:-}.json"
    : > "$1/watching"
    show_driver "$1"
    look_at_standing_screen "$1" < /dev/null > /dev/null 2>&1 4>&- &
    SCREEN_WATCH=$!
}

# Presses what the journal chose for a menu that waited, beside the loop: take_menu_choice <folder>
take_menu_choice() {
    [ -s "$1/menu-choice" ] && [ ! -e "$1/watching" ] || return 0
    mv -f "$1/menu-choice" "$1/menu-taken"
    : > "$1/watching"
    show_driver "$1"
    take_later_answer "$1" < /dev/null > /dev/null 2>&1 4>&- &
    SCREEN_WATCH=$!
}

# Stops keeping what the driver shows once the watch is over.
end_screen_watch() {
    [ -e "$1/watch-done" ] || return 0
    rm -f -- "$1/watch-done" "$1/watching"
    stop_output_reader "$1"
    rm -f -- "$1/screen.log"
    show_driver "$1"
}

# Looks at the screen once the driver was given news and started no turn with it, as a screen of its own then holds it:
# look_after_news <folder>
look_after_news() {
    [ -n "${JOURNAL_SCREEN_DRIVER:-}" ] && [ ! -e "$1/watching" ] || return 0
    if [ -e "$1/woken" ]; then
        rm -f -- "$1/woken"
        ask_for_look "$1" < /dev/null > /dev/null 2>&1 4>&- &
    fi
    [ -e "$1/look" ] || return 0
    rm -f -- "$1/look"
    : > "$1/watching"
    show_driver "$1"
    start_screen_watch "$1"
}

# Goes on with a driver the display of an older client started: go_on <folder> <driver process> <terminal mode>
go_on() {
    trap_ends "$1" "$3"
    name_client "$1"
    [ "$(stty size < /dev/tty)" = "$(cat "$1/size")" ] || pass_window_size "$1"
    show_until_end "$@"
}

# Reads the keys until the driver ended, and ends as it did: show_until_end <folder> <driver process> <terminal mode>
show_until_end() {
    local status
    trap 'pass_window_size "$FOLDER"' WINCH
    use_raw_keys
    start_request_watch "$1" "$2"
    read_keys "$@"
    stop_driver "$1"
    status=$(exit_status_of "$1")
    restore_terminal "$3" "$1"
    exit "$status"
}

# A closed terminal or a stop ends the driver too: trap_ends <folder> <terminal mode>
trap_ends() {
    FOLDER=$1
    SAVED_MODE=$2
    trap 'stop_driver "$FOLDER"; restore_terminal "$SAVED_MODE" "$FOLDER"; exit 130' INT HUP TERM
}

# Names the client whose lines this display runs, which says as well that it can go on with those of a newer one.
name_client() {
    (cd "$(dirname "$0")/.." && pwd) > "$1/client"
}

# Only the user may read the pipes and what the driver wrote.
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

# The driver runs under the system's script command, its input and output through the pipes.
start_driver() {
    local folder=$1 wrapper
    shift
    wrapper="$(dirname "$0")/../run-provider.sh"
    exec 3<>"$folder/input"
    exec 4<>"$folder/output"

    case "$(uname -s)" in
        # The Mac's script refuses a named pipe as its input but takes a plain one, so cat hands the keys over.
        Darwin) pass_keys "$folder" | script -q /dev/null "$wrapper" "$folder" "$@" >&4 2>&1 & ;;
        *) script -q -e -f -E never -c "$(quote_command "$wrapper" "$folder" "$@")" /dev/null <&3 >&4 2>&1 & ;;
    esac

    printf '%s' "$!" > "$folder/driver"
}

# Hands the keys over until the display is done; a cat that something else stopped is started again.
pass_keys() {
    while [ -d "$1" ]; do
        cat <&3
    done
}

# One line of words, each quoted for the shell, for script -c.
quote_command() {
    local word line=''
    for word in "$@"; do
        line="$line '$(printf '%s' "$word" | sed "s/'/'\\\\''/g")'"
    done

    printf '%s' "$line"
}

# The driver's output goes to the terminal while it is shown, after what it wrote while it was hidden.
show_driver() {
    stop_output_reader "$1"
    if [ -f "$1/hidden.log" ]; then
        cat "$1/hidden.log" > /dev/tty
        rm -f "$1/hidden.log"
    fi
    if [ -e "$1/watching" ]; then
        tee -a "$1/screen.log" <&4 > /dev/tty &
    else
        cat <&4 > /dev/tty &
    fi
    printf '%s' "$!" > "$1/reader"
    redraw_driver "$1"
}

# Shows the driver again once something else stopped the process that writes its output to the terminal.
keep_driver_shown() {
    local reader=
    [ ! -s "$1/reader" ] || read -r reader < "$1/reader" || [ -n "$reader" ] || return 0
    [ -n "$reader" ] && kill -0 "$reader" 2>/dev/null && return 0
    rm -f "$1/reader"
    show_driver "$1"
}

# The driver keeps writing while the second screen is shown; what it writes is kept in its log.
hide_driver() {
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

# A size one row larger and back makes the driver draw its screen again.
redraw_driver() {
    local inner rows columns
    inner=$(inner_terminal "$1") || return 0
    read -r rows columns < "$1/size"
    stty_of "$inner" rows "$((rows - 1))" columns "$columns"
    stty_of "$inner" rows "$rows" columns "$columns"
}

pass_window_size() {
    write_window_size "$1"
    redraw_driver "$1"
}

# The terminal the driver runs in, once the wrapper wrote it down.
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

# Each key arrives as it is typed; a read ends with the next one, or without one when the terminal is gone.
use_raw_keys() {
    stty raw -echo min 1 time 0 < /dev/tty
}

# Starts the watch beside the loop: start_request_watch <folder> <driver process>
start_request_watch() {
    KEY_READER=''
    # The signal only ends the wait for a key, after which the loop looks at what asks for it.
    trap ':' USR1
    [ -p "$1/tick" ] || mkfifo -m 600 "$1/tick"
    watch_requests "$1" "$2" < /dev/null > /dev/null 2>&1 3>&- 4>&- &
    REQUEST_WATCH=$!
}

# Signals the display each second for as long as something asks for it, and ends the read of the keys of a display that is
# gone. It starts no program while it looks, where the shell can give a read a time limit, as that of a Mac can.
#   watch_requests <folder> <driver process>
watch_requests() {
    local is_timed=no reader='' ticks=0
    TYPED_MARK=''
    TYPED_TICKS=0
    trap - HUP INT TERM WINCH USR1
    ! { echo | read -r -t 1 _; } 2> /dev/null || is_timed=yes
    exec 8<> "$1/tick"
    while kill -0 "$$" 2> /dev/null; do
        ticks=$((ticks + 1))
        if [ "$ticks" -ge "${JOURNAL_SCREEN_CHECK_EVERY:-15}" ]; then
            ticks=0
            check_standing_screen "$1"
        fi
        count_typed_line "$1"
        ! has_request "$1" "$2" || kill -USR1 "$$" 2> /dev/null
        if [ "$is_timed" = yes ]; then
            read -r -t 1 _ <&8 || :
        else
            sleep 1
        fi
    done
    [ ! -s "$1/key-reader" ] || { read -r reader < "$1/key-reader" || :; } 2> /dev/null
    [ -z "$reader" ] || kill "$reader" 2> /dev/null
}

# Whether the loop has something to do: has_request <folder> <driver process>
has_request() {
    local reader=''
    kill -0 "$2" 2> /dev/null || return 0
    [ ! -e "$1/open-settings" ] && [ ! -e "$1/interrupt" ] && [ ! -e "$1/disconnected" ] &&
        [ ! -e "$1/ask-updates" ] || return 0
    { [ ! -s "$1/wake-line" ] || [ -e "$1/typed" ]; } && [ ! -s "$1/newer-client" ] && [ ! -e "$1/watch-done" ] ||
        return 0
    [ ! -e "$1/enter-due" ] || return 0
    [ ! -e "$1/prompted" ] || { [ ! -e "$1/typed" ] && [ ! -e "$1/lost" ]; } || return 0
    [ ! -e "$1/woken" ] && [ ! -e "$1/look" ] && [ ! -e "$1/stood" ] || return 0
    [ ! -s "$1/menu-choice" ] || return 0
    [ ! -s "$1/settings-line" ] || [ -e "$1/asks" ] || [ -e "$1/typed" ] || return 0
    # The process that shows the driver was stopped by something else.
    [ -s "$1/reader" ] || return 1
    { read -r reader < "$1/reader" || :; } 2> /dev/null
    [ -n "$reader" ] && ! kill -0 "$reader" 2> /dev/null
}

stop_request_watch() {
    [ -n "${REQUEST_WATCH:-}" ] || return 0
    kill "$REQUEST_WATCH" 2> /dev/null
    wait "$REQUEST_WATCH" 2> /dev/null
    REQUEST_WATCH=''
}

# Waits for the next keys, which it leaves in the file chunk. It gives 1 when the terminal is gone, and 2 when a signal
# came first; the read then stays, so no key is lost: await_keys <folder>
await_keys() {
    local status
    if [ -z "$KEY_READER" ]; then
        dd bs=65536 count=1 < /dev/tty > "$1/chunk" 2> /dev/null &
        KEY_READER=$!
        printf '%s\n' "$KEY_READER" > "$1/key-reader"
    fi
    wait "$KEY_READER" 2> /dev/null
    status=$?
    ! kill -0 "$KEY_READER" 2> /dev/null || return 2
    # A signal that came as the read ended hides how it ended.
    if [ "$status" -gt 128 ]; then
        wait "$KEY_READER" 2> /dev/null
        status=$?
    fi
    KEY_READER=''
    [ "$status" -eq 0 ] || return 1
}

# Ends the read of the keys, before something else reads the terminal.
stop_key_reader() {
    [ -n "${KEY_READER:-}" ] || return 0
    kill "$KEY_READER" 2> /dev/null
    wait "$KEY_READER" 2> /dev/null
    KEY_READER=''
}

# Reads what is typed until the driver ends and passes it on; the switch key shows the settings in its place until
# they are left.
# Large reads and the shell's own matching keep a long paste fast.
read_keys() {
    local folder=$1 driver_pid=$2 saved_mode=$3 is_pasting=no empty_reads=0 empty_since='' text typed arrived
    while kill -0 "$driver_pid" 2>/dev/null; do
        end_screen_watch "$folder"
        look_after_news "$folder"
        look_after_quiet "$folder"
        take_menu_choice "$folder"
        keep_driver_shown "$folder"
        await_keys "$folder"
        arrived=$?
        [ "$arrived" -ne 1 ] || break
        if [ "$arrived" -eq 2 ]; then
            :
        elif [ -s "$folder/chunk" ]; then
            text=$(cat "$folder/chunk")
            typed=$(find_typed_text "$text" "$is_pasting")
            is_pasting=$(paste_state "$text" "$is_pasting")
            keep_unsent_text "$folder"
            mark_interruption "$folder" "$text"
            pass_to_driver "$folder" "$typed"
            empty_reads=0
        else
            empty_reads=$((empty_reads + 1))
            if [ "$empty_reads" -ge "$EMPTY_READS_OF_LOST_TERMINAL" ]; then
                typed=$(date +%s)
                [ "$typed" != "$empty_since" ] || break
                empty_since=$typed
                empty_reads=0
            fi
        fi
        press_requested_escape "$folder"
        take_typed_line "$folder"
        press_enter_again "$folder"
        type_waiting_line "$folder"
        type_settings_line "$folder"
        open_requested_settings "$folder"
        ask_about_updates "$folder"
        stop_disconnected_driver "$folder" "$driver_pid"
        [ "$is_pasting" = yes ] || take_newer_lines "$folder" "$driver_pid" "$saved_mode"
    done
}

# Goes on as the display of the client the waiter names, in this same process, so the driver, its pipes and what was typed
# stay: take_newer_lines <folder> <driver process> <terminal mode>
take_newer_lines() {
    local client
    [ -s "$1/newer-client" ] || return 0
    read -r client < "$1/newer-client"
    rm -f "$1/newer-client"
    [ -f "$client/lib/terminal-display.sh" ] || return 0
    stop_request_watch
    stop_key_reader
    export JOURNAL_BUNDLE="$client"
    exec sh "$client/lib/terminal-display.sh" --go-on "$@"
}

# Ends the driver when it still runs, such as after its terminal closed, so none goes on unseen. The script command waits
# for a driver that outlives its terminal, so the driver is told itself.
stop_driver() {
    local program
    [ -s "$1/driver" ] && kill -0 "$(cat "$1/driver")" 2>/dev/null || return 0
    if [ -s "$1/wrapper" ]; then
        for program in $(processes_under "$(cat "$1/wrapper")"); do
            kill -TERM "$program" 2>/dev/null
        done
    fi
    kill -TERM "$(cat "$1/driver")" 2>/dev/null
    return 0
}

# Every process the given one started, and those they started.
processes_under() {
    ps -axo pid=,ppid= 2>/dev/null | HOME=/dev/null jq -Rrn --arg root "$1" '
        [inputs | capture("^\\s*(?<pid>[0-9]+)\\s+(?<parent>[0-9]+)\\s*$")] as $processes |
        def below($pid):
            ($processes | map(select(.pid == $pid)) | first | .parent) as $parent |
            if $parent == $root then true elif $parent == null then false else below($parent) end;
        $processes[] | select(below(.pid)) | .pid'
}

# Stops the driver once the waiter found the journal ended its chat, so the journal command can show why.
stop_disconnected_driver() {
    [ -e "$1/disconnected" ] || return 0
    kill -TERM "$2" 2>/dev/null
}

# Keeps what was typed and not sent yet, and when the last key came.
keep_unsent_text() {
    touch "$1/unsent"
    HOME=/dev/null jq -nj --rawfile kept "$1/unsent" --rawfile chunk "$1/chunk" -f "$(dirname "$0")/unsent-text.jq" > "$1/unsent.next"
    mv "$1/unsent.next" "$1/unsent"
    date +%s > "$1/last-key"
}

# Marks that the user may have stopped the turn with Escape or Ctrl-C, which leaves a question too: a driver may hold its
# queue after that, so the next line is typed: mark_interruption <folder> <typed text>
mark_interruption() {
    case "$2" in
        "$ESCAPE_KEY" | *"$CANCEL_KEY"*)
            : > "$1/interrupted"
            rm -f "$1/asks"
            ;;
    esac
}

# Shows the settings when the hook left a request for them, as the switch key does.
open_requested_settings() {
    [ -e "$1/open-settings" ] || return 0
    rm -f "$1/open-settings"
    show_settings "$1"
}

# Asks whether this terminal updates by itself, once the waiter left the request of the chat and nobody types.
ask_about_updates() {
    local digest=
    [ -e "$1/ask-updates" ] && is_quiet "$1" || return 0
    read -r digest < "$1/ask-updates" || :
    rm -f "$1/ask-updates" "$1/update-refused" "$1/update-once"
    tell_update_question shown < /dev/null > /dev/null 2>&1 4>&- &
    show_in_place "$1" updates-screen.sh "$(head -n 1 "$JOURNAL_ORIGIN_FILE")" "$digest" "$1"
    # A second request that came while the question stood there has its answer.
    rm -f "$1/ask-updates"
    tell_update_question closed < /dev/null > /dev/null 2>&1 4>&- &
}

# Notifies the chat that the question stands in the terminal, or is gone: tell_update_question <shown or closed>
tell_update_question() {
    local origin
    . "$(dirname "$0")/digest.sh"
    . "$(dirname "$0")/signed-request.sh"
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE") || return 1
    printf 'header = "Journal-Update-Question: %s"\n' "$1" |
        send_signed_lines "${JOURNAL_TOKEN:-}" --fail --max-time 20 --request POST --output /dev/null \
            "$origin/terminal/sessions/sign"
}

# Presses Escape in the driver once the waiter asks for it, as the user stopped its turn from the chat.
press_requested_escape() {
    [ -e "$1/interrupt" ] || return 0
    rm -f "$1/interrupt"
    printf '\033' >&3
}

# Types the line the waiter left for the driver, which starts a turn and so ends an interruption. It waits while the
# line before it may still be taken.
type_waiting_line() {
    [ -s "$1/wake-line" ] && [ ! -e "$1/typed" ] || return 0
    type_line "$1" "$1/wake-line" wake
    [ -s "$1/wake-line" ] || rm -f "$1/interrupted"
}

# Types the line that sets the model, the effort or the window, which a driver takes also while it works. The driver may
# ask whether to switch, with yes chosen; on an empty line the second Enter does nothing. While the driver shows a question
# of its own the line waits, as an Enter would answer it.
type_settings_line() {
    [ ! -e "$1/asks" ] && [ ! -e "$1/typed" ] || return 0
    type_line "$1" "$1/settings-line" confirm
}

# Types the line of the file once nobody typed for a moment: the unsent text goes, the line is sent with Enter after a
# pause (sooner reads as a paste), and the unsent text comes back, after a wake line only once that was taken:
# type_line <folder> <file> <confirm or wake>
type_line() {
    local folder=$1 line=$2 unsent
    [ -s "$line" ] && is_quiet "$folder" || return 0
    unsent=$(cat "$folder/unsent" 2>/dev/null)
    erase_text "$unsent" >&3
    # The prompt hook makes this file once the driver takes a line.
    [ "${3:-}" != wake ] || rm -f "$folder/prompted"
    cat "$line" >&3
    sleep 0.2
    printf '\r' >&3
    if [ "${3:-}" = confirm ]; then
        sleep 1
        printf '\r' >&3
        sleep 0.2
    fi
    if [ "${3:-}" = wake ]; then
        keep_typed_line "$folder" "$unsent"
    else
        printf '%s' "$unsent" >&3
    fi
    rm -f "$line"
}

# Keeps that a line was typed and holds the unsent text back: keep_typed_line <folder> <unsent text>
keep_typed_line() {
    printf '%s' "$2" >> "$1/held"
    : > "$1/unsent"
    rm -f "$1/lost" "$1/enter-due"
    printf '%s 0\n' "$(date +%s)" > "$1/typed"
}

# Gives the held text back once the driver took the typed line, as its prompt hook shows: take_typed_line <folder>
take_typed_line() {
    local held
    [ -e "$1/prompted" ] && { [ -e "$1/typed" ] || [ -e "$1/lost" ]; } || return 0
    rm -f "$1/typed" "$1/lost" "$1/enter-due"
    held=$(cat "$1/held" 2>/dev/null)
    rm -f "$1/held"
    [ -n "$held" ] || return 0
    printf '%s' "$held" >&3
    printf '%s' "$held" >> "$1/unsent"
}

# Counts in the watch how long the typed line stands, without starting a program: count_typed_line <folder>
count_typed_line() {
    local mark=''
    if [ ! -e "$1/typed" ]; then
        TYPED_MARK=''
        return 0
    fi
    { read -r mark < "$1/typed" || :; } 2> /dev/null
    if [ "$mark" != "$TYPED_MARK" ]; then
        TYPED_MARK=$mark
        TYPED_TICKS=0
        return 0
    fi
    TYPED_TICKS=$((TYPED_TICKS + 1))
    is_wait_over "$TYPED_TICKS" "${mark##* }" || return 0
    TYPED_TICKS=0
    : > "$1/enter-due"
}

# Whether the line stood long enough since the last Enter: is_wait_over <seconds> <presses so far>
is_wait_over() {
    local seconds=$1 presses=$2
    set -- $ENTER_WAITS
    shift "$presses"
    [ "$seconds" -ge "${1:-0}" ]
}

# Presses Enter again on a line the driver did not take, unless the user typed since or the driver asks a question, and
# gives up after the last time: press_enter_again <folder>
press_enter_again() {
    local presses=''
    [ -e "$1/enter-due" ] || return 0
    rm -f "$1/enter-due"
    [ -e "$1/typed" ] && [ ! -e "$1/asks" ] && [ ! -s "$1/unsent" ] && is_quiet "$1" || return 0
    read -r _ presses < "$1/typed"
    if [ "$presses" -ge "$ENTER_PRESSES" ]; then
        mv -f "$1/typed" "$1/lost"
        tell_line_not_taken < /dev/null > /dev/null 2>&1 4>&- &
        return 0
    fi
    printf '\r' >&3
    printf '%s %s\n' "$(date +%s)" "$((presses + 1))" > "$1/typed"
}

# Notifies the chat that the typed line still waits in the terminal for an Enter of the user.
tell_line_not_taken() {
    . "$JOURNAL_BUNDLE/lib/texts.sh"
    tell_screen "$(print_text display.line_not_taken)"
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
# the key goes on first, the driver keeps working, and the text typed after the key follows once they are left.
pass_to_driver() {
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

# Shows the settings in the driver's place until they are left; the driver keeps working behind them.
show_settings() {
    show_in_place "$1" settings-screen.sh
}

# Runs a script of the client on the terminal until it ends, while the driver keeps working behind it:
# show_in_place <folder> <script> [argument]
show_in_place() {
    local folder=$1 script=$2
    shift 2
    hide_driver "$folder"
    stop_key_reader
    sh "$(dirname "$0")/../$script" "$@" < /dev/tty
    use_raw_keys
    show_driver "$folder"
}

# The driver's exit status, as the wrapper kept it.
exit_status_of() {
    if [ -s "$1/status" ]; then
        cat "$1/status"
    else
        printf '0'
    fi
}

# The empty byte wakes the process that hands the keys over, which then finds the driver and the folder gone.
restore_terminal() {
    [ -z "${SCREEN_WATCH:-}" ] || kill "$SCREEN_WATCH" 2> /dev/null
    stop_request_watch
    stop_key_reader
    stop_output_reader "$2"
    stty "$1" < /dev/tty
    # The journal command reads whether the driver ever began.
    [ ! -e "$2/started" ] || [ ! -d "${JOURNAL_CHAT_FOLDER:-}" ] || : > "$JOURNAL_CHAT_FOLDER/started"
    rm -rf "$2"
    printf '\000' >&3
}

main "$@"
