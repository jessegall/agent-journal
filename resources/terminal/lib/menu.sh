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
    printf '\033[?25h\033[?1049l' > /dev/tty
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
        *) printf 'escape' ;;
    esac
}

menu_value() {
    local found
    found=$(printf '%s\n' "$1" | awk -v id="$2" 'index($0, id "=") == 1 {print substr($0, length(id) + 2); exit}')
    printf '%s\n' "$found" | jq -e -r '.'
}
