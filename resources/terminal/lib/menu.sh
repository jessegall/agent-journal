#!/bin/sh
# Sourced by the launcher and the installer. Menus draw to the controlling terminal and return chosen JSON values on stdout.

# Shows a menu of the bundle with the state the given command prints, and prints the values chosen.
show_menu() (
    local menu=$1 state
    shift
    state=$(mktemp "${TMPDIR:-/tmp}/journal-menu-state.XXXXXXXX") || return 1
    trap 'rm -f -- "$state"' 0
    "$@" > "$state" || return 1
    menu_run "$JOURNAL_BUNDLE/menus/$menu.json" "$state"
)

menu_has_terminal() (
    [ -t 0 ] && [ -t 2 ] && (stty -g < /dev/tty) > /dev/null 2>&1
)

menu_run() (
    local menu=$1 state=$2 saved_mode scratch status=0
    menu_has_terminal || return 1
    saved_mode=$(stty -g < /dev/tty) || return 1
    scratch=$(mktemp -d "${TMPDIR:-/tmp}/journal-menu.XXXXXXXX") || return 1
    trap 'menu_restore "$saved_mode" "$scratch"' 0
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
    menu_enter || return 1
    menu_loop "$menu" "$state" "$scratch" || status=$?
    return "$status"
)

menu_enter() {
    stty -icanon -echo -isig -ixon -icrnl min 0 time 1 < /dev/tty || return 1
    printf '\033[?1049h\033[?25l' > /dev/tty
}

menu_restore() {
    printf '\033[?2004l\033[?25h\033[?1049l' > /dev/tty
    stty "$1" < /dev/tty
    rm -rf -- "$2"
}

menu_loop() {
    local menu=$1 state=$2 scratch=$3 key controls size height width colors drawn_size= dirty=yes
    colors=yes
    if [ "${NO_COLOR+x}" = x ] || [ "${TERM:-dumb}" = dumb ]; then
        colors=no
    fi

    controls=$(jq -e --slurpfile s "$state" -f "$JOURNAL_BUNDLE/fill.jq" "$menu") || return 1
    controls=$(printf '%s\n' "$controls" | menu_step init) || return 1

    while :; do
        size=$(stty size < /dev/tty) || return 1
        height=${size% *}
        width=${size#* }
        if [ "$height" -eq 0 ]; then height=24; fi
        if [ "$width" -eq 0 ]; then width=80; fi

        if [ "$dirty" = yes ] || [ "$size" != "$drawn_size" ]; then
            printf '%s\n' "$controls" | jq -e -j --argjson height "$height" --argjson width "$width" \
                --arg colors "$colors" -f "$JOURNAL_BUNDLE/menu-draw.jq" > /dev/tty || return 1
            drawn_size=$size
            dirty=no
        fi

        key=$(menu_read_key "$scratch") || return 1
        case "$key" in
            escape) return 1 ;;
            interrupt) return 130 ;;
            idle) continue ;;
        esac

        dirty=yes
        controls=$(printf '%s\n' "$controls" | menu_step "$key") || return 1
        case $(printf '%s\n' "$controls" | jq -r '.result // "pending"') in
            submit) printf '%s\n' "$controls" | menu_step values; return $? ;;
            back) return 2 ;;
        esac
    done
}

# Shows a screen over the whole terminal and prints what was chosen as JSON, its {state.<name>} marks filled from the
# state file when one is given. Esc prints what was typed and ends with 1. With --plain or a dumb terminal it asks with
# numbered lines; with no terminal at all it ends with 2, as only a user can answer it.
screen_run() (
    local screen=$1 values=${2:-} saved_mode scratch status=0
    menu_has_terminal || return 2
    if [ "${JOURNAL_PLAIN:-}" = yes ] || [ "${TERM:-dumb}" = dumb ]; then
        screen_ask_plainly "$screen"
        return $?
    fi
    saved_mode=$(stty -g < /dev/tty) || return 1
    scratch=$(mktemp -d "${TMPDIR:-/tmp}/journal-screen.XXXXXXXX") || return 1
    trap 'menu_restore "$saved_mode" "$scratch"' 0
    trap 'exit 130' INT
    trap 'exit 143' TERM
    trap 'exit 129' HUP
    menu_enter || return 1
    screen_loop "$screen" "$scratch" "$values" || status=$?
    return "$status"
)

screen_loop() {
    local screen=$1 scratch=$2 values=$3 state key size drawn_size= dirty=yes colors theme result tick=0 turning
    local filled= seen=
    colors=$(screen_colours)
    theme=$(screen_theme)
    if [ -n "$values" ]; then
        seen=$(cat "$values")
        filled=$(screen_filled "$screen" "$values" "$scratch") || return 1
        state=$(jq -c --arg key init -f "$JOURNAL_BUNDLE/menu-state.jq" "$filled") || return 1
    else
        state=$(jq -c --arg key init -f "$JOURNAL_BUNDLE/menu-state.jq" "$screen") || return 1
    fi
    turning=$(printf '%s\n' "$state" | jq -r 'any(.screen.sections[]; .type == "progress" and .total == null)')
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
            escape)
                printf '%s\n' "$state" | jq -c '{action: "quit", key: .focus, values, choices}'
                return 1
                ;;
            interrupt) return 130 ;;
            idle)
                # A spinner turns a frame each tenth of a second the keyboard is quiet.
                tick=$((tick + 1))
                [ "$turning" = true ] && dirty=yes
                # Values another process writes, such as the checks of an installer, show as they change.
                if [ -n "$values" ] && [ "$(cat "$values")" != "$seen" ]; then
                    seen=$(cat "$values")
                    if [ "$(jq -r '.finished // ""' "$values")" = yes ]; then
                        printf '%s\n' '{"action":"finished"}'
                        return 0
                    fi
                    filled=$(screen_filled "$screen" "$values" "$scratch") || return 1
                    state=$(printf '%s\n' "$state" | jq -c --arg key reload --argjson screen "$(cat "$filled")" \
                        -f "$JOURNAL_BUNDLE/menu-state.jq") || return 1
                    dirty=yes
                fi
                continue
                ;;
        esac

        dirty=yes
        state=$(printf '%s\n' "$state" | jq -c --arg key "$key" -f "$JOURNAL_BUNDLE/menu-state.jq") || return 1
        result=$(printf '%s\n' "$state" | jq -c '.result // empty')
        if [ -n "$result" ]; then
            printf '%s\n' "$result"
            return 0
        fi
    done
}

# A copy of the screen with its marks filled, among the loop's scratch files so it goes with them.
screen_filled() {
    jq --argjson state "$(cat "$2")" -f "$JOURNAL_BUNDLE/screen-fill.jq" "$1" > "$3/filled.json" || return 1
    printf '%s\n' "$3/filled.json"
}

# The screen as plain lines: its title, its notices, and its choices numbered; the number typed picks one.
screen_ask_plainly() {
    local screen=$1 answer
    jq -r -f "$JOURNAL_BUNDLE/screen-plain.jq" "$screen" > /dev/tty || return 1
    printf '%s' '> ' > /dev/tty
    IFS= read -r answer < /dev/tty || return 1
    jq -c --arg answer "$answer" -f "$JOURNAL_BUNDLE/screen-plain-answer.jq" "$screen"
}

# Each row of the screen is a line of the drawing; only the lines that differ from the last drawing are written.
draw_changed_rows() {
    printf '%s\n' "$1" | jq -r --argjson height "${2% *}" --argjson width "${2#* }" --arg colors "$3" --arg theme "$4" \
        --argjson tick "$6" -f "$JOURNAL_BUNDLE/screen-draw.jq" > "$5/drawing" || return 1
    awk 'FILENAME == ARGV[1] { drawn[FNR] = $0; next } $0 != drawn[FNR] { printf "%s", $0 }' "$5/drawn" "$5/drawing" > /dev/tty
    mv "$5/drawing" "$5/drawn"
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

# A terminal that names its background colour light in COLORFGBG gets the light colours; any other the dark ones.
screen_theme() {
    case "${COLORFGBG:-}" in
        *\;7|*\;15) printf 'light\n' ;;
        *) printf 'dark\n' ;;
    esac
}

menu_step() {
    jq -e -r --arg key "$1" -f "$JOURNAL_BUNDLE/menu-step.jq"
}

menu_read_key() {
    local byte
    byte=$(dd bs=1 count=1 < /dev/tty 2>/dev/null && printf '.') || return 1
    case "$byte" in
        .) printf 'idle' ;;
        "$(printf '\004').") printf 'escape' ;;
        "$(printf '\003').") printf 'interrupt' ;;
        "$(printf '\033').") menu_read_escape "$1" ;;
        "$(printf '\t').") printf 'tab' ;;
        "$(printf '\r')."|'
.') printf 'enter' ;;
        "$(printf '\177')."|"$(printf '\010').") printf 'backspace' ;;
        ' .') printf 'space' ;;
        *) menu_read_text "${byte%.}" ;;
    esac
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
        '[D'|'OD') printf 'back' ;;
        '[2') menu_read_paste_start "$1" ;;
        *) printf 'escape' ;;
    esac
}

# A bracketed paste starts with ESC [200~ and ends with ESC [201~; what stands between arrives as one text. F12, ESC
# [24~, leaves the screen as Esc does.
menu_read_paste_start() {
    local next rest
    next=$(dd bs=1 count=1 < /dev/tty 2>/dev/null)
    case "$next" in
        0) rest=$(dd bs=1 count=2 < /dev/tty 2>/dev/null) ;;
        4)
            dd bs=1 count=1 < /dev/tty > /dev/null 2>&1
            printf 'escape'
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

menu_value() {
    local found
    found=$(printf '%s\n' "$1" | awk -v id="$2" 'index($0, id "=") == 1 {print substr($0, length(id) + 2); exit}')
    printf '%s\n' "$found" | jq -e -r '.'
}
