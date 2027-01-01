#!/bin/sh
# Sourced by the launcher and the installer. Screens draw to the controlling terminal and print what was chosen as JSON.

# shellcheck disable=SC1091
. "$JOURNAL_BUNDLE/lib/texts.sh"
# A folder in the temporary folder that belongs to this user alone, so nobody else can put a file in it that a screen
# would act on; a new one when somebody else has the name.
own_menu_folder() {
    local folder
    folder="${TMPDIR:-/tmp}/journal-menu-$(id -u)"
    mkdir -m 700 "$folder" 2> /dev/null || :
    if [ -d "$folder" ] && [ ! -L "$folder" ] && [ -O "$folder" ] && chmod 700 "$folder"; then
        printf '%s\n' "$folder"
    else
        mktemp -d "${TMPDIR:-/tmp}/journal-menu.XXXXXXXX"
    fi
}

# The script that holds the screen: the first one that loads this library; the steps it runs share its screen.
JOURNAL_MENU_OWNER=${JOURNAL_MENU_OWNER:-$$}
# The folder of the files its steps share about the screen: it stays the same when a step keeps a work folder of its own.
JOURNAL_MENU_FOLDER=${JOURNAL_MENU_FOLDER:-$(own_menu_folder)}
export JOURNAL_MENU_OWNER JOURNAL_MENU_FOLDER

# After this many looks without a key a screen that shows no progress rests: it looks each second in place of ten times.
REST_AFTER=30

has_menu_terminal() (
    [ -t 0 ] && [ -t 2 ] && (stty -g < /dev/tty) > /dev/null 2>&1
)

enter_menu() {
    stop_spinner
    stty -icanon -echo -isig -ixon -icrnl min 0 time 1 < /dev/tty || return 1
    is_menu_held || printf '\033[?1049h' > /dev/tty
    printf '\033[?25l' > /dev/tty
}

# A held screen stays in place between screens, so the next one draws over it with no blank screen in between.
restore_menu() {
    if is_menu_held; then
        printf '\033[?2004l' > /dev/tty
    else
        printf '\033[?2004l\033[?25h\033[?1049l' > /dev/tty
    fi
    stty "$1" < /dev/tty
    rm -rf -- "$2"
}

# Keeps the screen of the menus from one screen to the next, for a script that shows several in a row.
# Plain prompts and a dumb terminal draw no full screen, so they are never held.
hold_menu() {
    [ "${JOURNAL_PLAIN:-}" != yes ] && [ "${TERM:-dumb}" != dumb ] || return 0
    : > "$(print_held_file)"
    printf '\033[?1049h\033[?25l' > /dev/tty
}

# Gives the script one folder for all it keeps while it runs, the screens and what is typed in them included, removed
# however the script ends: by itself, with Ctrl+C or Ctrl+D, or with its terminal.
keep_work_folder() {
    local folder
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal-work.XXXXXXXX") || exit 1
    export TMPDIR="$folder"
    trap remove_work_folder 0
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
}

# Removes the script's folder, before another program takes the script's place or runs for the user; a script that keeps
# none has nothing to remove.
remove_work_folder() {
    case "${TMPDIR:-}" in */journal-work.*) ;; *) return 0 ;; esac
    trap - 0 INT TERM HUP
    rm -rf -- "$TMPDIR"
    export TMPDIR="${TMPDIR%/*}"
}

# Runs the command on one held screen, from its first screen to its last, and gives the screen back however it ends,
# also when it stops the script; the command's status is kept. It runs in a shell of its own, so the script's own traps
# stay.
run_held_menu() (
    status=0
    has_menu_terminal || {
        "$@"
        return
    }
    hold_menu
    trap release_menu 0
    "$@" || status=$?
    return "$status"
)

# Gives the terminal back after a held screen: the spinner stops and the user's own screen returns.
release_menu() {
    stop_spinner
    is_menu_held || return 0
    printf '\033[?25h\033[?1049l' > /dev/tty
    rm -f -- "$(print_held_file)"
}

# The file that says the screen is held, one for each script that shows menus and the steps it runs.
print_held_file() {
    printf '%s/journal-held.%s\n' "$JOURNAL_MENU_FOLDER" "$JOURNAL_MENU_OWNER"
}

is_menu_held() {
    [ -f "$(print_held_file)" ]
}

# The file that holds the process id of the spinner on a chosen row, one for each script that shows menus and the steps
# it runs, so a step that draws stops the spinner of the row that started it.
print_spinner_file() {
    printf '%s/journal-spinner.%s\n' "$JOURNAL_MENU_FOLDER" "$JOURNAL_MENU_OWNER"
}

stop_spinner() {
    local file pid folder
    file=$(print_spinner_file)
    [ -f "$file" ] && [ -O "$file" ] || return 0
    pid=$(sed -n 1p "$file")
    folder=$(sed -n 2p "$file")
    kill "$pid" 2> /dev/null
    wait_for_end "$pid"
    # A spinner stopped before its own clean-up trap was set leaves its folder to the one that stops it.
    case "$folder" in */journal-spin.*) [ ! -O "$folder" ] || rm -rf -- "$folder" ;; esac
    rm -f -- "$file"
}

# Waits at most a second until the process ended, so a spinner draws no last frame over the next screen.
wait_for_end() {
    local tries=0
    while [ "$tries" -lt 50 ] && kill -0 "$1" 2> /dev/null; do
        sleep 0.02
        tries=$((tries + 1))
    done
}

# Draws the progress spinner in front of the chosen item, and on a held screen keeps it turning until the next screen;
# nothing turns for a choice made by a key on another item, or on a screen without items.
spin_chosen() {
    local pending spin tick=$6 wide
    pending=$(printf '%s\n' "$1" | HOME=/dev/null jq -c 'select(.result.key == .focus and .focus != null) | . + {pending: true}') || return 0
    [ -n "$pending" ] || return 0
    wide=$(has_details "$pending") || return 0
    draw_changed_lines "$pending" "$2" "$3" "$4" "$5" "$tick" "$wide" || return 0
    is_menu_held || return 0
    spin=$(mktemp -d "${TMPDIR:-/tmp}/journal-spin.XXXXXXXX") || return 0
    cp "$5/drawn" "$spin/drawn"
    (
        # The folder and its clean-up are set together, before the spinner can be stopped; a TERM ends the shell
        # without its exit trap unless it is caught.
        # shellcheck disable=SC2064
        trap "rm -rf -- '$spin'" 0
        # Its pause ends with it, so nothing runs on once the screen is gone. The empty job comes first, as the trap
        # would otherwise end what the shell around it started last.
        : &
        trap 'kill "$!" 2> /dev/null; exit 143' TERM HUP INT
        # A script that ended without stopping its spinner takes it along.
        while kill -0 "$JOURNAL_MENU_OWNER" 2> /dev/null; do
            tick=$((tick + 1))
            draw_changed_lines "$pending" "$2" "$3" "$4" "$spin" "$tick" "$wide" || exit 0
            sleep 0.1 &
            wait "$!"
        done
    ) > /dev/null 2>&1 &
    printf '%s\n%s\n' "$!" "$spin" > "$(print_spinner_file)"
}

# Shows a screen over the whole terminal and prints what was chosen as JSON, its {state.<name>} marks filled from the
# state file when one is given. A key the screen binds to leave it, such as Esc, prints what was typed and ends with 1. With --plain or a dumb terminal it asks with
# numbered lines; with no terminal at all it ends with 2, as only a user can answer it.
run_one_screen() (
    local screen=$1 values=${2:-} saved_mode scratch status=0
    has_menu_terminal || return 2
    if [ "${JOURNAL_PLAIN:-}" = yes ] || [ "${TERM:-dumb}" = dumb ]; then
        show_screen_plainly "$screen" "$values"
        return $?
    fi
    saved_mode=$(stty -g < /dev/tty) || return 1
    scratch=$(mktemp -d "${TMPDIR:-/tmp}/journal-screen.XXXXXXXX") || return 1
    # shellcheck disable=SC2064
    trap "restore_menu '$saved_mode' '$scratch'" 0
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
    enter_menu || return 1
    run_screen_loop "$screen" "$scratch" "$values" || status=$?
    # Ctrl+C and quit stop the script that showed the screen, after the terminal is given back, as Ctrl+C would without a
    # screen.
    if [ "$status" -eq 130 ]; then
        restore_menu "$saved_mode" "$scratch"
        trap - 0
        kill -INT "$$"
    fi
    return "$status"
)

# Shows a screen and does what its chosen row or key names: 0 goes on, 1 is Esc, back or close, 3 keeps the screen.
# An action the library does not know runs the function action_<type> of the script that showed the screen.
run_screen() {
    local screen=$1 values=${2:-} choice status MENU_OPEN=$1 MENU_FIRST=${MENU_FIRST:-$1}
    while :; do
        status=0
        choice=$(run_one_screen "$screen" "$values" < /dev/tty 2> /dev/tty) || return $?
        act_on "$choice" "$values" || status=$?
        # 4 closes every screen above the first, which is then shown again with what took its place.
        [ "$status" -eq 4 ] && [ "$screen" = "$MENU_FIRST" ] && status=3
        [ "$status" -eq 3 ] || return "$status"
    done
}

# Shows a screen like run_screen for a script that runs alone in its terminal, such as the installer: a quit (Ctrl+D)
# stops its whole process group, a subshell it asked from included, as Ctrl+C does; any other status is passed on.
run_screen_alone() {
    local status=0
    run_screen "$@" || status=$?
    [ "$status" -ne 130 ] || { kill -INT 0; exit 130; }
    return "$status"
}

# Does what a screen's answer names, by the type of its action; the values are the screen's state file.
act_on() {
    local action type
    keep_typed "$1" "${2:-}"
    action=$(printf '%s\n' "$1" | HOME=/dev/null jq -c '.on_select // {type: (if .action == "finished" then "finished" else "choose" end)}')
    type=$(printf '%s\n' "$action" | HOME=/dev/null jq -r '.type')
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
        show_menu) run_screen "$JOURNAL_COMMANDS/$(action_value "$action" menu)" "$2" ;;
        open_in_browser) open_state_address "$action" "$2" ;;
        open_page) open_page "$action" ;;
        *) return 3 ;;
    esac
}

# Keeps what was typed into the fields of the screen beside its values file, to be sent with the next choice, and the
# values of the screen as it was drawn when the choice was made.
keep_typed() {
    [ -n "$2" ] || return 0
    printf '%s\n' "$1" | HOME=/dev/null jq -c '.values | if type == "object" then . else {} end' > "$2.typed" 2> /dev/null || :
    printf '%s\n' "$1" | HOME=/dev/null jq -c '.seen | if type == "object" then . else {} end' > "$2.seen" 2> /dev/null || :
}

# Shows a page's address and opens it in the browser once the user agrees; the folder's key never goes along.
open_page() {
    local address values
    address=$(action_value "$1" address)
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 3
    HOME=/dev/null jq -n --arg address "$address" --arg project "$(basename "${JOURNAL_PROJECT_ROOT:-$PWD}")" \
        '{address: $address, project: $project}' > "$values"
    if run_one_screen "$JOURNAL_BUNDLE/browser/open-page.json" "$values" < /dev/tty > /dev/null 2> /dev/tty; then
        open_address "$address"
    fi
    rm -f -- "$values"
    return 3
}

# Keeps the action's value under its name in the screen's state file, and goes on.
set_state_value() {
    HOME=/dev/null jq --arg name "$(action_value "$1" name)" --arg value "$(action_value "$1" value)" '. + {($name): $value}' "$2" \
        > "$2.set" && mv "$2.set" "$2"
}

# Runs a step of the release, a script found by its path under JOURNAL_COMMANDS, and ends with its status; the step draws
# on the held screen, so the chosen row's spinner stops first.
run_step() {
    stop_spinner
    sh "$JOURNAL_COMMANDS/$(action_value "$1" step)"
}

# Opens the address the screen's state holds under the action's value name in the system's browser, and keeps the screen.
open_state_address() {
    local address
    address=$(HOME=/dev/null jq -r --arg name "$(action_value "$1" value)" '.[$name] // ""' "$2")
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
    HOME=/dev/null jq --arg note "$(print_text menu.no_browser)" '. + {browser_note: $note}' "$values" > "$values.new" &&
        mv "$values.new" "$values"
}

# One value of an action.
action_value() {
    printf '%s\n' "$1" | HOME=/dev/null jq -r --arg name "$2" '(.values | objects | .[$name]) // ""'
}

# Answers that the work a screen shows is done, when the values say so. An empty file says nothing, which jq 1.6 would
# end as a yes.
is_work_finished() {
    [ -s "$1" ] && HOME=/dev/null jq -ce 'select(.finished == "yes") | {action: "finished"}' "$1"
}

# How the spinner of the screen turns: yes for a step whose end is not known, one with a known end not reached yet or a
# step of a row of steps that runs, slowly for a row that runs beside others, and no.
print_spinner_turning() {
    printf '%s\n' "$1" | HOME=/dev/null jq -r 'if any(.screen.sections[];
        (.type == "progress" and (.total == null or ((.done | tonumber? // 0) < (.total | tonumber? // 0))))
        or (.type == "steps" and any(.steps[]?; .state == "Running"))) then "yes"
        elif any(.screen.sections[]; .type == "list" and any(.items[]?; .mark == "running")) then "slowly"
        else "no" end'
}

run_screen_loop() {
    local screen=$1 scratch=$2 values=$3 state key size drawn_size= dirty=yes colors theme result tick=0 turning glyphs wide
    local filled= seen= quiet=0
    colors=$(print_colours)
    glyphs=$(print_glyphs)
    theme=$(print_theme)
    if [ -n "$values" ]; then
        seen=$(print_screen_values "$values")
        is_work_finished "$values" && return 0
        filled=$(fill_screen "$screen" "$values" "$scratch") || return 1
        state=$(HOME=/dev/null jq -c --arg key init -f "$JOURNAL_BUNDLE/menu-state.jq" "$filled") || return 1
    else
        state=$(HOME=/dev/null jq -c --arg key init -f "$JOURNAL_BUNDLE/menu-state.jq" "$screen") || return 1
    fi
    turning=$(print_spinner_turning "$state")
    wide=$(has_details "$state") || return 1
    printf '\033[?2004h' > /dev/tty
    while :; do
        size=$(stty size < /dev/tty) || return 130
        if [ "$size" != "$drawn_size" ]; then
            : > "$scratch/drawn"
        fi
        if [ "$dirty" = yes ] || [ "$size" != "$drawn_size" ]; then
            draw_changed_lines "$state" "$size" "$colors" "$theme" "$scratch" "$tick" "$wide" || return 1
            drawn_size=$size
            dirty=no
        fi

        key=$(read_key "$scratch") || return 130
        case "$key" in
            interrupt) return 130 ;;
            idle)
                # A window that was closed reads as a quiet keyboard, and only a write fails on it.
                printf '\033[m' 2> /dev/null > /dev/tty || return 130
                # A spinner turns a frame each tenth of a second the keyboard is quiet.
                tick=$((tick + 1))
                quiet=$((quiet + 1))
                [ "$turning" = no ] || dirty=yes
                [ "$quiet" -ne "$REST_AFTER" ] || [ "$turning" = yes ] || wait_for_key 10
                # Values another process writes, such as the checks of an installer, show as they change.
                if [ -n "$values" ] && [ "$(print_screen_values "$values")" != "$seen" ]; then
                    seen=$(print_screen_values "$values")
                    is_work_finished "$values" && return 0
                    filled=$(fill_screen "$screen" "$values" "$scratch") || return 1
                    state=$(printf '%s\n' "$state" | HOME=/dev/null jq -c --arg key reload --argjson screen "$(cat "$filled")" \
                        -f "$JOURNAL_BUNDLE/menu-state.jq") || return 1
                    turning=$(print_spinner_turning "$state")
                    wide=$(has_details "$state") || return 1
                    dirty=yes
                    quiet=0
                    wait_for_key 1
                fi
                continue
                ;;
        esac

        [ "$quiet" -lt "$REST_AFTER" ] || wait_for_key 1
        quiet=0
        dirty=yes
        state=$(printf '%s\n' "$state" | HOME=/dev/null jq -c --arg key "$key" -f "$JOURNAL_BUNDLE/menu-state.jq") || return 1
        wide=$(has_details "$state") || return 1
        result=$(printf '%s\n' "$state" | HOME=/dev/null jq -c '.result // empty')
        if [ -n "$result" ] && is_quitting_screen "$result"; then
            printf '%s\n' "$result"
            return 130
        fi
        if [ -n "$result" ] && is_leaving_screen "$result"; then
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
is_quitting_screen() {
    printf '%s\n' "$1" | HOME=/dev/null jq -e '.action == "leave" and .on_select.type == "quit"' > /dev/null
}

# Whether the screen's answer is to leave it, as the binding of the key pressed says.
is_leaving_screen() {
    printf '%s\n' "$1" | HOME=/dev/null jq -e '.action == "leave"' > /dev/null
}

# A copy of the screen with its marks filled, among the loop's scratch files so it goes with them.
# A screen's values: its values file, with the values of its .more file beside it written by a second writer, such as
# the lines of the details.
print_screen_values() {
    if [ -f "$1.more" ]; then
        HOME=/dev/null jq -c -s 'add' "$1" "$1.more" 2> /dev/null || cat "$1"
    else
        cat "$1"
    fi
}

fill_screen() {
    HOME=/dev/null jq --argjson state "$(print_screen_values "$2")" -f "$JOURNAL_BUNDLE/screen-fill.jq" "$1" > "$3/filled.json" || return 1
    printf '%s\n' "$3/filled.json"
}

# The screen as plain lines, its marks filled from the values: a numbered row is chosen by its number, or the usual one by
# Enter, the fields of a screen with nothing else are typed one by one, Enter goes on where the screen offers it, a screen
# of work follows it until it is finished, and any other goes back at Enter.
show_screen_plainly() {
    local screen=$1 values=${2:-} shown status=0
    shown=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    if [ -n "$values" ]; then
        HOME=/dev/null jq --argjson state "$(print_screen_values "$values")" -f "$JOURNAL_BUNDLE/screen-fill.jq" "$screen" > "$shown" || status=1
    else
        cp "$screen" "$shown" || status=1
    fi
    [ "$status" -ne 0 ] || choose_plainly "$shown" "$values" "$screen" || status=$?
    rm -f -- "$shown"
    return "$status"
}

choose_plainly() {
    local line
    HOME=/dev/null jq -r --argjson now "$(date +%s)" -f "$JOURNAL_BUNDLE/screen-plain.jq" "$1" > /dev/tty || return 1
    case "$(HOME=/dev/null jq -r -f "$JOURNAL_BUNDLE/screen-plain-input.jq" "$1")" in
        fields) type_fields_plainly "$1" ;;
        enter)
            printf '%s ' "$(print_text menu.press_enter)" > /dev/tty
            IFS= read -r line < /dev/tty || return 1
            printf '%s\n' '{"action":"choose","key":"","values":{},"choices":{}}'
            ;;
        wait) follow_work_plainly "$3" "$2" ;;
        back)
            printf '%s ' "$(print_text menu.press_enter_back)" > /dev/tty
            IFS= read -r line < /dev/tty || :
            return 1
            ;;
        *) choose_number_plainly "$1" ;;
    esac
}

# Asks for the number of a choice until one of them is typed, and gives that choice; Enter alone takes the usual one. A
# text field among the choices is typed first, and the choices are written again with it.
choose_number_plainly() {
    local line choice usual
    usual=$(HOME=/dev/null jq -r --arg part usual -f "$JOURNAL_BUNDLE/screen-plain.jq" "$1") || return 1
    while :; do
        [ -z "$usual" ] || print_text menu.press_enter_for choice "$usual" > /dev/tty
        printf '%s' '> ' > /dev/tty
        IFS= read -r line < /dev/tty || return 1
        choice=$(HOME=/dev/null jq -c --arg answer "$line" -f "$JOURNAL_BUNDLE/screen-plain-answer.jq" "$1") || return 1
        case "$(printf '%s\n' "$choice" | HOME=/dev/null jq -r '.action')" in
            choose) break ;;
            type) type_row_plainly "$1" "$choice" || return 1 ;;
            *) print_text menu.choose_number > /dev/tty ;;
        esac
        HOME=/dev/null jq -r --arg part choices -f "$JOURNAL_BUNDLE/screen-plain.jq" "$1" > /dev/tty || return 1
    done
    printf '%s\n' "$choice"
}

# Asks for the text of the field that was chosen among the rows, and puts it in the screen's file; Enter keeps what it has.
type_row_plainly() {
    local line
    printf '%s: ' "$(printf '%s\n' "$2" | HOME=/dev/null jq -r '.label')" > /dev/tty
    IFS= read -r line < /dev/tty || return 1
    [ -n "$line" ] || return 0
    printf '%s\n' "$2" | HOME=/dev/null jq -c --arg value "$line" '{(.key): $value}' > "$1.line" || return 1
    keep_typed_fields "$1" "$1.line"
    rm -f -- "$1.line"
}

# Waits until the work of the screen is finished, and writes how far it is each time that changes: its step, every ten
# percent and every minute.
follow_work_plainly() {
    local screen=$1 values=$2 begun seen= line
    begun=$(date +%s)
    until is_work_finished "$values"; do
        line=$(print_work_line "$screen" "$values" "$begun") || line=$seen
        [ -z "$seen" ] || [ "$line" = "$seen" ] || printf '%s\n' "$line" > /dev/tty
        seen=$line
        sleep 1
    done
}

# How far the work of the screen is, on one line; work that does not say when it started counts from the time given.
print_work_line() {
    HOME=/dev/null jq -c --argjson state "$(print_screen_values "$2")" -f "$JOURNAL_BUNDLE/screen-fill.jq" "$1" |
        HOME=/dev/null jq -c --argjson begun "$3" '.sections |= map(if .type == "progress" then .started |= (numbers // $begun) else . end)' |
        HOME=/dev/null jq -r --arg part work --argjson now "$(date +%s)" -f "$JOURNAL_BUNDLE/screen-plain.jq"
}

# Asks for each field in turn, offering its value; Enter keeps the value shown. Gives what was typed as the screen's
# first button would.
type_fields_plainly() {
    local typed name label value line tab
    tab=$(printf '\t')
    typed='{}'
    while IFS=$tab read -r name label value; do
        printf '%s [%s]: ' "$label" "$value" > /dev/tty
        IFS= read -r line < /dev/tty || return 1
        typed=$(printf '%s' "$typed" | HOME=/dev/null jq -c --arg name "$name" --arg value "${line:-$value}" '. + {($name): $value}')
    done << FIELDS
$(HOME=/dev/null jq -r '.sections[] | select(.type == "field") | [.field.name, .field.label, (.field.value // "")] | @tsv' "$1")
FIELDS
    HOME=/dev/null jq -c --argjson values "$typed" '{action: "choose", key: ([.sections[] | select(.type == "button") | .key][0] // ""), values: $values, choices: {}}' "$1"
}

# Whether the screen has details, shown or not: such a screen keeps the wide column, so its bars keep their width when
# the details open or close.
has_details() {
    printf '%s\n' "$1" | HOME=/dev/null jq '[.screen.sections[] | select(.type == "details")] | length > 0'
}

# Each row of the screen is a line of the drawing; only the lines that differ from the last drawing are written.
draw_changed_lines() {
    printf '%s\n' "$1" | HOME=/dev/null jq -r --argjson height "${2% *}" --argjson width "${2#* }" --arg colors "$3" --arg theme "$4" \
        --arg glyphs "${glyphs:-unicode}" --argjson tick "$6" --argjson now "$(date +%s)" --argjson wide "$7" \
        -f "$JOURNAL_BUNDLE/screen-draw.jq" > "$5/drawing" || return 1
    print_changed_lines "$5/drawn" < "$5/drawing" > /dev/tty
    mv "$5/drawing" "$5/drawn"
}

# The lines read from standard input that differ from the same line of the file, written in one go without line ends.
print_changed_lines() {
    local line drawn changed=
    while IFS= read -r line; do
        IFS= read -r drawn <&3 || drawn=
        [ "$line" = "$drawn" ] || changed=$changed$line
    done 3< "$1"
    printf '%s' "$changed"
}

# No colour when NO_COLOR is set, even empty, or the terminal is dumb; 256 colours where the terminal says it has them.
print_colours() {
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
print_glyphs() {
    if [ "${JOURNAL_ASCII:-}" = yes ] || [ "${TERM:-dumb}" = dumb ]; then
        printf 'ascii\n'
    else
        printf 'unicode\n'
    fi
}

# A terminal that names its background colour light in COLORFGBG gets the light colours; any other the dark ones.
print_theme() {
    case "${COLORFGBG:-}" in
        *\;7|*\;15) printf 'light\n' ;;
        *) printf 'dark\n' ;;
    esac
}

# How many tenths of a second a look at the keyboard lasts; a key ends it at once.
wait_for_key() {
    stty min 0 time "$1" < /dev/tty
}

# Names the key pressed, and only names it: what it does comes from the screen's bindings. Ctrl+C is the interrupt, which
# stops the script; idle is a tenth of a second without a key, or a whole one while the screen rests.
read_key() {
    local byte
    byte=$(dd bs=1 count=1 < /dev/tty 2>/dev/null && printf '.') || return 1
    case "$byte" in
        .) printf 'idle' ;;
        "$(printf '\003').") printf 'interrupt' ;;
        "$(printf '\033').") read_escape "$1" ;;
        "$(printf '\t').") printf 'tab' ;;
        "$(printf '\r')."|'
.') printf 'enter' ;;
        "$(printf '\177')."|"$(printf '\010').") printf 'backspace' ;;
        *) read_control_key "${byte%.}" ;;
    esac
}

# A letter pressed with Control as ctrl+<letter>, which the screen's keys say what to do with; any other byte as text.
read_control_key() {
    local code LC_ALL
    code=$(LC_ALL=C printf '%d' "'$1")
    if [ "$code" -ge 1 ] && [ "$code" -le 26 ]; then
        printf 'ctrl+%s' "$(printf 'abcdefghijklmnopqrstuvwxyz' | cut -c "$code")"
        return
    fi
    read_text "$1"
}

read_text() {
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

read_escape() {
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
        '[2') read_paste_start "$1" ;;
        '['?)
            skip_sequence "${suffix#?}"
            printf 'idle'
            ;;
        *) printf 'escape' ;;
    esac
}

# Reads the rest of a sequence that is no key, up to the letter or sign it ends with. A terminal sends one by itself, such
# as ESC [I once its window is clicked: skip_sequence <its first character>
skip_sequence() {
    local next=$1
    while :; do
        case "$next" in
            [0-9\;:\<=\>?]) next=$(dd bs=1 count=1 < /dev/tty 2>/dev/null) ;;
            *) return 0 ;;
        esac
    done
}

# A bracketed paste starts with ESC [200~ and ends with ESC [201~; what stands between arrives as one text. F12 is
# ESC [24~.
read_paste_start() {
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
    read_paste
}

read_paste() {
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
keep_typed_fields() {
    [ -f "$2" ] || return 0
    HOME=/dev/null jq --slurpfile typed "$2" '($typed[0] // {}) as $given
        | .sections |= map(.field.name as $name
            | if .type == "field" and ($given | has($name)) then .field.value = $given[$name] else . end)' \
        "$1" > "$1.typed" && mv "$1.typed" "$1"
}

# Shows one line alone on the terminal, such as what a stopped screen still waits for.
show_line() {
    printf '\033[2J\033[H%s' "$1" > /dev/tty 2> /dev/null || :
}

# Shows why work did not happen, on the failure screen with its title, until Esc.
show_failure() {
    local values
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 0
    HOME=/dev/null jq -n --arg title "$1" --arg message "$2" --arg project "$(basename "${JOURNAL_PROJECT_ROOT:-}")" \
        '{title: $title, message: $message, project: $project}' > "$values" &&
        run_one_screen "$JOURNAL_BUNDLE/offline/failure.json" "$values" < /dev/tty > /dev/null 2> /dev/tty
    rm -f -- "$values"
}
