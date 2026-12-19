#!/bin/sh
# Sourced by the launcher and the installer. Screens draw to the controlling terminal and print what was chosen as JSON.

# shellcheck disable=SC1091
. "$JOURNAL_BUNDLE/lib/texts.sh"
# The script that holds the screen: the first one that loads this library; the steps it runs share its screen.
JOURNAL_MENU_OWNER=${JOURNAL_MENU_OWNER:-$$}
export JOURNAL_MENU_OWNER

menu_has_terminal() (
    [ -t 0 ] && [ -t 2 ] && (stty -g < /dev/tty) > /dev/null 2>&1
)

menu_enter() {
    menu_stop_spinner
    stty -icanon -echo -isig -ixon -icrnl min 0 time 1 < /dev/tty || return 1
    menu_is_held || printf '\033[?1049h' > /dev/tty
    printf '\033[?25l' > /dev/tty
}

# A held screen stays in place between screens, so the next one draws over it with no blank screen in between.
menu_restore() {
    if menu_is_held; then
        printf '\033[?2004l' > /dev/tty
    else
        printf '\033[?2004l\033[?25h\033[?1049l' > /dev/tty
    fi
    stty "$1" < /dev/tty
    rm -rf -- "$2"
}

# Keeps the screen of the menus from one screen to the next, for a script that shows several in a row.
# Plain prompts and a dumb terminal draw no full screen, so they are never held.
menu_hold() {
    [ "${JOURNAL_PLAIN:-}" != yes ] && [ "${TERM:-dumb}" != dumb ] || return 0
    : > "$(menu_held_file)"
    printf '\033[?1049h\033[?25l' > /dev/tty
}

# Runs the command on one held screen, from its first screen to its last, and gives the screen back however it ends,
# also when it stops the script; the command's status is kept.
menu_held() {
    local status=0
    menu_has_terminal || {
        "$@"
        return
    }
    menu_hold
    trap menu_release 0
    "$@" || status=$?
    trap - 0
    menu_release
    return "$status"
}

# Gives the terminal back after a held screen: the spinner stops and the user's own screen returns.
menu_release() {
    menu_stop_spinner
    menu_is_held || return 0
    printf '\033[?25h\033[?1049l' > /dev/tty
    rm -f -- "$(menu_held_file)"
}

# The file that says the screen is held, one for each script that shows menus and the steps it runs.
menu_held_file() {
    printf '%s/journal-held.%s\n' "${TMPDIR:-/tmp}" "$JOURNAL_MENU_OWNER"
}

menu_is_held() {
    [ -f "$(menu_held_file)" ]
}

# The file that holds the process id of the spinner on a chosen row, one for each script that shows menus and the steps
# it runs, so a step that draws stops the spinner of the row that started it.
menu_spinner_file() {
    printf '%s/journal-spinner.%s\n' "${TMPDIR:-/tmp}" "$JOURNAL_MENU_OWNER"
}

menu_stop_spinner() {
    local file pid folder
    file=$(menu_spinner_file)
    [ -f "$file" ] || return 0
    pid=$(sed -n 1p "$file")
    folder=$(sed -n 2p "$file")
    kill "$pid" 2> /dev/null
    # A spinner stopped before its own clean-up trap was set leaves its folder to the one that stops it.
    [ -z "$folder" ] || rm -rf -- "$folder"
    rm -f -- "$file"
}

# Draws the progress spinner in front of the chosen item, and on a held screen keeps it turning until the next screen;
# nothing turns for a choice made by a key on another item, or on a screen without items.
spin_chosen() {
    local pending spin tick=$6
    pending=$(printf '%s\n' "$1" | jq -c 'select(.result.key == .focus and .focus != null) | . + {pending: true}') || return 0
    [ -n "$pending" ] || return 0
    draw_changed_rows "$pending" "$2" "$3" "$4" "$5" "$tick" || return 0
    menu_is_held || return 0
    spin=$(mktemp -d "${TMPDIR:-/tmp}/journal-spin.XXXXXXXX") || return 0
    cp "$5/drawn" "$spin/drawn"
    (
        # The folder and its clean-up are set together, before the spinner can be stopped; a TERM ends the shell
        # without its exit trap unless it is caught.
        # shellcheck disable=SC2064
        trap "rm -rf -- '$spin'" 0
        trap 'exit 143' TERM HUP INT
        while :; do
            tick=$((tick + 1))
            draw_changed_rows "$pending" "$2" "$3" "$4" "$spin" "$tick" || exit 0
            sleep 0.1
        done
    ) > /dev/null 2>&1 &
    printf '%s\n%s\n' "$!" "$spin" > "$(menu_spinner_file)"
}

# Shows a screen over the whole terminal and prints what was chosen as JSON, its {state.<name>} marks filled from the
# state file when one is given. A key the screen binds to leave it, such as Esc, prints what was typed and ends with 1. With --plain or a dumb terminal it asks with
# numbered lines; with no terminal at all it ends with 2, as only a user can answer it.
screen_run() (
    local screen=$1 values=${2:-} saved_mode scratch status=0
    menu_has_terminal || return 2
    if [ "${JOURNAL_PLAIN:-}" = yes ] || [ "${TERM:-dumb}" = dumb ]; then
        screen_ask_plainly "$screen" "$values"
        return $?
    fi
    saved_mode=$(stty -g < /dev/tty) || return 1
    scratch=$(mktemp -d "${TMPDIR:-/tmp}/journal-screen.XXXXXXXX") || return 1
    # shellcheck disable=SC2064
    trap "menu_restore '$saved_mode' '$scratch'" 0
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
    menu_enter || return 1
    screen_loop "$screen" "$scratch" "$values" || status=$?
    # Ctrl+C and quit stop the script that showed the screen, after the terminal is given back, as Ctrl+C would without a
    # screen.
    if [ "$status" -eq 130 ]; then
        menu_restore "$saved_mode" "$scratch"
        trap - 0
        kill -INT "$$"
    fi
    return "$status"
)

# Shows a screen and does what its chosen row or key names: 0 goes on, 1 is Esc, back or close, 3 keeps the screen.
# An action the library does not know runs the function action_<type> of the script that showed the screen.
screen_act() {
    local screen=$1 values=${2:-} answer status MENU_OPEN=$1 MENU_FIRST=${MENU_FIRST:-$1}
    while :; do
        status=0
        answer=$(screen_run "$screen" "$values" < /dev/tty 2> /dev/tty) || return $?
        act_on "$answer" "$values" || status=$?
        # 4 closes every screen above the first, which is then shown again with what took its place.
        [ "$status" -eq 4 ] && [ "$screen" = "$MENU_FIRST" ] && status=3
        [ "$status" -eq 3 ] || return "$status"
    done
}

# Shows a screen like screen_act for a script that runs alone in its terminal, such as the installer: a quit (Ctrl+D)
# stops its whole process group, a subshell it asked from included, as Ctrl+C does; any other status is passed on.
ask_screen() {
    local status=0
    screen_act "$@" || status=$?
    [ "$status" -ne 130 ] || { kill -INT 0; exit 130; }
    return "$status"
}

# Does what a screen's answer names, by the type of its action; the values are the screen's state file.
act_on() {
    local action type
    keep_typed "$1" "${2:-}"
    action=$(printf '%s\n' "$1" | jq -c '.on_select // {type: (if .action == "finished" then "finished" else "choose" end)}')
    type=$(printf '%s\n' "$action" | jq -r '.type')
    if command -v "action_$type" > /dev/null 2>&1; then
        "action_$type" "$action" "$2"
        return
    fi
    case "$type" in
        choose | go_on | start | next | try_again | finished) return 0 ;;
        go_back | close | cancel) return 1 ;;
        quit) return 130 ;;
        run_step) run_step "$action" ;;
        set_value) set_state_value "$action" "$2" ;;
        show_menu) screen_act "$JOURNAL_COMMANDS/$(action_value "$action" menu)" "$2" ;;
        open_in_browser) open_state_address "$action" "$2" ;;
        open_page) open_page "$action" ;;
        fetch_menu | post_choice) show_answer "$action" "$2" ;;
        *) return 3 ;;
    esac
}

# Keeps what was typed into the fields of the screen beside its values file, to be sent with the next choice, and the
# values of the screen as it was drawn when the choice was made.
keep_typed() {
    [ -n "$2" ] || return 0
    printf '%s\n' "$1" | jq -c '.values | if type == "object" then . else {} end' > "$2.typed" 2> /dev/null || :
    printf '%s\n' "$1" | jq -c '.seen | if type == "object" then . else {} end' > "$2.seen" 2> /dev/null || :
}

# Asks the journal for the screen an action names, and shows it where the action's target says: above the open screen,
# in its place, or in place of the first one, closing every screen above it. Keeps the open screen when the journal
# does not answer.
show_answer() {
    local action=$1 typed=${2:+$2.typed} folder status=0
    folder=$(mktemp -d) || return 3
    if [ "$(printf '%s\n' "$action" | jq -r .type)" = post_choice ]; then
        post_choice "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" "$(action_value "$action" address)" \
            "$(action_value "$action" screen)" "$(action_value "$action" button)" "$MENU_OPEN" "$folder/screen.json" "$typed" || status=$?
    else
        fetch_screen "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" "$(action_value "$action" address)" "$folder/screen.json" 20 ||
            status=$?
    fi
    [ "$status" -eq 0 ] || { rm -rf -- "$folder"; return 3; }
    keep_focus "$folder/screen.json" "$(action_value "$action" button)"
    place_answer "$(action_value "$action" target)" "$folder/screen.json" || status=$?
    rm -rf -- "$folder"
    return "$status"
}

# Puts the screen where the target says, and ends as the open screen goes on from there: a screen shown above it keeps
# the open one when it is left.
place_answer() {
    local status=0
    case "$1" in
        open)
            replace_screen "$2" "$MENU_OPEN"
            return 3
            ;;
        first)
            replace_screen "$2" "$MENU_FIRST"
            return 4
            ;;
        *)
            screen_act "$2" || status=$?
            [ "$status" -gt 1 ] || status=3
            return "$status"
            ;;
    esac
}

# Puts the cursor of the screen on the row of the name when the screen has one, as when a chosen file is marked.
keep_focus() {
    [ -n "$2" ] || return 0
    jq --arg focus "$2" 'if [.sections[] | .items[]? | .key] | index($focus) then . + {focus: $focus} else . end' "$1" \
        > "$1.focused" && mv "$1.focused" "$1"
}

# Shows a page's address and opens it in the browser once the user agrees; the folder's key never goes along.
open_page() {
    local address values
    address=$(action_value "$1" address)
    values=$(mktemp) || return 3
    jq -n --arg address "$address" --arg project "$(basename "${JOURNAL_PROJECT_ROOT:-$PWD}")" \
        '{address: $address, project: $project}' > "$values"
    if screen_run "$JOURNAL_BUNDLE/browser/open-page.json" "$values" < /dev/tty > /dev/null 2> /dev/tty; then
        open_address "$address"
    fi
    rm -f -- "$values"
    return 3
}

# Keeps the action's value under its name in the screen's state file, and goes on.
set_state_value() {
    jq --arg name "$(action_value "$1" name)" --arg value "$(action_value "$1" value)" '. + {($name): $value}' "$2" \
        > "$2.set" && mv "$2.set" "$2"
}

# Runs a step of the release, a script found by its path under JOURNAL_COMMANDS, and ends with its status; the step draws
# on the held screen, so the chosen row's spinner stops first.
run_step() {
    menu_stop_spinner
    sh "$JOURNAL_COMMANDS/$(action_value "$1" step)"
}

# Opens the address the screen's state holds under the action's value name in the system's browser, and keeps the screen.
open_state_address() {
    local address
    address=$(jq -r --arg name "$(action_value "$1" value)" '.[$name] // ""' "$2")
    if [ -n "$address" ] && ! open_address "$address"; then
        note_missing_browser "$2"
    fi
    return 3
}

# Opens an address with the system's own opener; ends with 1 where there is none, such as a server reached over SSH.
open_address() {
    if [ "$(uname -s)" = Darwin ]; then
        open "$1" > /dev/null 2>&1 || :
    elif command -v wslview > /dev/null 2>&1; then
        wslview "$1" > /dev/null 2>&1 || :
    elif command -v xdg-open > /dev/null 2>&1 && [ -n "${DISPLAY:-}${WAYLAND_DISPLAY:-}" ]; then
        xdg-open "$1" > /dev/null 2>&1 || :
    else
        return 1
    fi
}

# Writes into the screen's values that this machine has no browser, so the screen says where to open the address.
note_missing_browser() {
    local values=$1
    jq --arg note "$(text_of menu.no_browser)" '. + {browser_note: $note}' "$values" > "$values.new" &&
        mv "$values.new" "$values"
}

# One value of an action.
action_value() {
    printf '%s\n' "$1" | jq -r --arg name "$2" '(.values | objects | .[$name]) // ""'
}

# Answers that the work a screen shows is done, when the values say so.
tell_finished() {
    jq -ce 'select(.finished == "yes") | {action: "finished"}' "$1"
}

# Whether a spinner on the screen turns: a step whose end is not known, one with a known end not reached yet, a check
# that is running, or a step of a row of steps that runs.
spinner_turns() {
    printf '%s\n' "$1" | jq -r 'any(.screen.sections[];
        (.type == "progress" and (.total == null or ((.done | tonumber? // 0) < (.total | tonumber? // 0))))
        or (.type == "list" and any(.items[]?; .mark == "running"))
        or (.type == "steps" and any(.steps[]?; .state == "Running")))'
}

screen_loop() {
    local screen=$1 scratch=$2 values=$3 state key size drawn_size= dirty=yes colors theme result tick=0 turning glyphs
    local filled= seen=
    colors=$(screen_colours)
    glyphs=$(screen_glyphs)
    theme=$(screen_theme)
    if [ -n "$values" ]; then
        seen=$(values_of "$values")
        tell_finished "$values" && return 0
        filled=$(screen_filled "$screen" "$values" "$scratch") || return 1
        state=$(jq -c --arg key init -f "$JOURNAL_BUNDLE/menu-state.jq" "$filled") || return 1
    else
        state=$(jq -c --arg key init -f "$JOURNAL_BUNDLE/menu-state.jq" "$screen") || return 1
    fi
    turning=$(spinner_turns "$state")
    printf '\033[?2004h' > /dev/tty
    while :; do
        size=$(stty size < /dev/tty) || return 1
        if [ "$size" != "$drawn_size" ]; then
            : > "$scratch/drawn"
        fi
        if [ "$dirty" = yes ] || [ "$size" != "$drawn_size" ]; then
            draw_changed_rows "$state" "$size" "$colors" "$theme" "$scratch" "$tick" || return 1
            drawn_size=$size
            dirty=no
        fi

        key=$(menu_read_key "$scratch") || return 1
        case "$key" in
            interrupt) return 130 ;;
            idle)
                # A spinner turns a frame each tenth of a second the keyboard is quiet.
                tick=$((tick + 1))
                [ "$turning" = true ] && dirty=yes
                # Values another process writes, such as the checks of an installer, show as they change.
                if [ -n "$values" ] && [ "$(values_of "$values")" != "$seen" ]; then
                    seen=$(values_of "$values")
                    tell_finished "$values" && return 0
                    filled=$(screen_filled "$screen" "$values" "$scratch") || return 1
                    state=$(printf '%s\n' "$state" | jq -c --arg key reload --argjson screen "$(cat "$filled")" \
                        -f "$JOURNAL_BUNDLE/menu-state.jq") || return 1
                    turning=$(spinner_turns "$state")
                    dirty=yes
                fi
                continue
                ;;
        esac

        dirty=yes
        state=$(printf '%s\n' "$state" | jq -c --arg key "$key" -f "$JOURNAL_BUNDLE/menu-state.jq") || return 1
        result=$(printf '%s\n' "$state" | jq -c '.result // empty')
        if [ -n "$result" ] && quits_screen "$result"; then
            printf '%s\n' "$result"
            return 130
        fi
        if [ -n "$result" ] && leaves_screen "$result"; then
            printf '%s\n' "$result"
            return 1
        fi
        if [ -n "$result" ]; then
            spin_chosen "$state" "$drawn_size" "$colors" "$theme" "$scratch" "$tick"
            printf '%s\n' "$result"
            return 0
        fi
    done
}

# Whether the screen's answer is to quit, such as Ctrl+D, which stops the script as Ctrl+C does.
quits_screen() {
    printf '%s\n' "$1" | jq -e '.action == "leave" and .on_select.type == "quit"' > /dev/null
}

# Whether the screen's answer is to leave it, as the binding of the key pressed says.
leaves_screen() {
    printf '%s\n' "$1" | jq -e '.action == "leave"' > /dev/null
}

# A copy of the screen with its marks filled, among the loop's scratch files so it goes with them.
# A screen's values: its values file, with the values of its .more file beside it written by a second writer, such as
# the lines of the details.
values_of() {
    if [ -f "$1.more" ]; then
        jq -c -s 'add' "$1" "$1.more" 2> /dev/null || cat "$1"
    else
        cat "$1"
    fi
}

screen_filled() {
    jq --argjson state "$(values_of "$2")" -f "$JOURNAL_BUNDLE/screen-fill.jq" "$1" > "$3/filled.json" || return 1
    printf '%s\n' "$3/filled.json"
}

# The screen as plain lines, its marks filled from the values: a numbered row is chosen by its number, fields are typed
# one by one, Enter goes on where the screen offers it, and a screen of work waits until the work says it is finished.
screen_ask_plainly() {
    local screen=$1 values=${2:-} shown status=0
    shown=$(mktemp) || return 1
    if [ -n "$values" ]; then
        jq --argjson state "$(cat "$values")" -f "$JOURNAL_BUNDLE/screen-fill.jq" "$screen" > "$shown" || status=1
    else
        cp "$screen" "$shown" || status=1
    fi
    [ "$status" -ne 0 ] || answer_plainly "$shown" "$values" || status=$?
    rm -f -- "$shown"
    return "$status"
}

answer_plainly() {
    local answer
    jq -r -f "$JOURNAL_BUNDLE/screen-plain.jq" "$1" > /dev/tty || return 1
    case "$(jq -r -f "$JOURNAL_BUNDLE/screen-plain-input.jq" "$1")" in
        fields) type_fields_plainly "$1" ;;
        enter)
            printf '%s ' "$(text_of menu.press_enter)" > /dev/tty
            IFS= read -r answer < /dev/tty || return 1
            printf '%s\n' '{"action":"choose","key":"","values":{},"choices":{}}'
            ;;
        wait)
            until [ -n "$2" ] && tell_finished "$2"; do
                sleep 1
            done
            ;;
        *)
            printf '%s' '> ' > /dev/tty
            IFS= read -r answer < /dev/tty || return 1
            jq -c --arg answer "$answer" -f "$JOURNAL_BUNDLE/screen-plain-answer.jq" "$1"
            ;;
    esac
}

# Asks for each field in turn, offering its value; Enter keeps the value shown. Gives what was typed as the screen's
# first button would.
type_fields_plainly() {
    local typed name label value answer tab
    tab=$(printf '\t')
    typed='{}'
    while IFS=$tab read -r name label value; do
        printf '%s [%s]: ' "$label" "$value" > /dev/tty
        IFS= read -r answer < /dev/tty || return 1
        typed=$(printf '%s' "$typed" | jq -c --arg name "$name" --arg value "${answer:-$value}" '. + {($name): $value}')
    done << FIELDS
$(jq -r '.sections[] | select(.type == "field") | [.field.name, .field.label, (.field.value // "")] | @tsv' "$1")
FIELDS
    jq -c --argjson values "$typed" '{action: "choose", key: ([.sections[] | select(.type == "button") | .key][0] // ""), values: $values, choices: {}}' "$1"
}

# Whether the screen has details, shown or not: such a screen keeps the wide column, so its bars keep their width when
# the details open or close.
shows_details() {
    printf '%s\n' "$1" | jq '[.screen.sections[] | select(.type == "details")] | length > 0'
}

# Each row of the screen is a line of the drawing; only the lines that differ from the last drawing are written.
draw_changed_rows() {
    printf '%s\n' "$1" | jq -r --argjson height "${2% *}" --argjson width "${2#* }" --arg colors "$3" --arg theme "$4" \
        --arg glyphs "${glyphs:-unicode}" --argjson tick "$6" --argjson now "$(date +%s)" --argjson wide "$(shows_details "$1")" \
        -f "$JOURNAL_BUNDLE/screen-draw.jq" > "$5/drawing" || return 1
    changed_lines "$5/drawn" < "$5/drawing" > /dev/tty
    mv "$5/drawing" "$5/drawn"
}

# The lines read from standard input that differ from the same line of the file, written in one go without line ends.
changed_lines() {
    local line drawn changed=
    while IFS= read -r line; do
        IFS= read -r drawn <&3 || drawn=
        [ "$line" = "$drawn" ] || changed=$changed$line
    done 3< "$1"
    printf '%s' "$changed"
}

# No colour when NO_COLOR is set, even empty, or the terminal is dumb; 256 colours where the terminal says it has them.
screen_colours() {
    if [ "${NO_COLOR+x}" = x ] || [ "${TERM:-dumb}" = dumb ]; then
        printf 'no\n'
        return
    fi
    case "${COLORTERM:-}:${TERM:-}" in
        *truecolor*|*24bit*|*256color*) printf '256\n' ;;
        *) printf '16\n' ;;
    esac
}

# Signs, rules and bars are drawn in Unicode, with or without colour, and in plain characters on a dumb terminal or with
# JOURNAL_ASCII=yes, so colour and characters are chosen apart.
screen_glyphs() {
    if [ "${JOURNAL_ASCII:-}" = yes ] || [ "${TERM:-dumb}" = dumb ]; then
        printf 'ascii\n'
    else
        printf 'unicode\n'
    fi
}

# A terminal that names its background colour light in COLORFGBG gets the light colours; any other the dark ones.
screen_theme() {
    case "${COLORFGBG:-}" in
        *\;7|*\;15) printf 'light\n' ;;
        *) printf 'dark\n' ;;
    esac
}

# Names the key pressed, and only names it: what it does comes from the screen's bindings. Ctrl+C is the interrupt, which
# stops the script; idle is a tenth of a second without a key.
menu_read_key() {
    local byte
    byte=$(dd bs=1 count=1 < /dev/tty 2>/dev/null && printf '.') || return 1
    case "$byte" in
        .) printf 'idle' ;;
        "$(printf '\003').") printf 'interrupt' ;;
        "$(printf '\033').") menu_read_escape "$1" ;;
        "$(printf '\t').") printf 'tab' ;;
        "$(printf '\r')."|'
.') printf 'enter' ;;
        "$(printf '\177')."|"$(printf '\010').") printf 'backspace' ;;
        *) menu_read_other "${byte%.}" ;;
    esac
}

# A letter pressed with Control as ctrl+<letter>, which the screen's keys say what to do with; any other byte as text.
menu_read_other() {
    local code LC_ALL
    code=$(LC_ALL=C printf '%d' "'$1")
    if [ "$code" -ge 1 ] && [ "$code" -le 26 ]; then
        printf 'ctrl+%s' "$(printf 'abcdefghijklmnopqrstuvwxyz' | cut -c "$code")"
        return
    fi
    menu_read_text "$1"
}

menu_read_text() {
    local byte=$1 code more=0 rest LC_ALL
    code=$(LC_ALL=C printf '%d' "'$byte")
    case "$code" in
        19[2-9]|2[01][0-9]|22[0-3]) more=1 ;;
        22[4-9]|23[0-9]) more=2 ;;
        24[0-4]) more=3 ;;
    esac

    if [ "$more" -gt 0 ]; then
        rest=$(dd bs=1 count="$more" < /dev/tty 2>/dev/null) || return 1
        byte="$byte$rest"
    fi

    if [ "$code" -lt 32 ]; then
        printf 'idle'
        return
    fi

    printf 'text:%s' "$byte"
}

menu_read_escape() {
    local reader timer suffix
    dd bs=1 count=2 < /dev/tty > "$1/escape" 2>/dev/null &
    reader=$!
    (
        sleep 0.05
        kill "$reader" 2>/dev/null
    ) &
    timer=$!
    wait "$reader" 2>/dev/null || :
    kill "$timer" 2>/dev/null || :
    wait "$timer" 2>/dev/null || :
    suffix=$(cat "$1/escape")
    case "$suffix" in
        '[A'|'OA') printf 'up' ;;
        '[B'|'OB') printf 'down' ;;
        '[C'|'OC') printf 'right' ;;
        '[D'|'OD') printf 'left' ;;
        '[2') menu_read_paste_start "$1" ;;
        *) printf 'escape' ;;
    esac
}

# A bracketed paste starts with ESC [200~ and ends with ESC [201~; what stands between arrives as one text. F12 is
# ESC [24~.
menu_read_paste_start() {
    local next rest
    next=$(dd bs=1 count=1 < /dev/tty 2>/dev/null)
    case "$next" in
        0) rest=$(dd bs=1 count=2 < /dev/tty 2>/dev/null) ;;
        4)
            dd bs=1 count=1 < /dev/tty > /dev/null 2>&1
            printf 'f12'
            return
            ;;
        *) rest= ;;
    esac
    [ "$rest" = '0~' ] || { printf 'idle'; return; }
    menu_read_paste
}

menu_read_paste() {
    local text= byte
    while byte=$(dd bs=1 count=1 < /dev/tty 2>/dev/null && printf '.'); do
        [ "$byte" != . ] || continue
        text="$text${byte%.}"
        case "$text" in
            *"$(printf '\033')[201~")
                printf 'paste:%s' "${text%"$(printf '\033')[201~"}"
                return
                ;;
        esac
    done
    return 1
}

# Puts what was typed into the fields of the screen in the file.
menu_keep_typed() {
    [ -f "$2" ] || return 0
    jq --slurpfile typed "$2" '($typed[0] // {}) as $given
        | .sections |= map(if .type == "field" and ($given | has(.field.name)) then .field.value = $given[.field.name] else . end)' \
        "$1" > "$1.typed" && mv "$1.typed" "$1"
}

# Shows one line alone on the terminal, such as what a stopped screen still waits for.
show_line() {
    printf '\033[2J\033[H%s' "$1" > /dev/tty 2> /dev/null || :
}

# Shows why work did not happen, on the failure screen with its title, until Esc.
tell_failure() {
    local values
    values=$(mktemp) || return 0
    jq -n --arg title "$1" --arg message "$2" --arg project "$(basename "${JOURNAL_PROJECT_ROOT:-}")" \
        '{title: $title, message: $message, project: $project}' > "$values" &&
        screen_run "$JOURNAL_BUNDLE/offline/failure.json" "$values" < /dev/tty > /dev/null 2> /dev/tty
    rm -f -- "$values"
}
