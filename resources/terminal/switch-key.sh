#!/bin/sh
# Chooses the key that switches between a running program and its settings: a function key pressed twice, or o for Off.
# Usage: switch-key.sh
set -u

. "$(dirname "$0")/lib/switch-key.sh"

main() {
    local saved_mode first second name
    saved_mode=$(stty -g < /dev/tty) || exit 1
    trap "stty $saved_mode < /dev/tty" 0
    printf 'The switch key is %s. Press the function key to use instead, or o to turn switching off.\r\n' \
        "$(switch_key)" > /dev/tty
    first=$(read_key)
    if [ "$first" = o ]; then
        save_key off
        printf 'Switching is off: no key is taken from the program. Open the settings with journal settings.\r\n' > /dev/tty
        return 0
    fi
    name=$(switch_key_named "$first") || refuse_key "$first"
    printf 'Press %s once more to confirm your terminal sends it.\r\n' "$name" > /dev/tty
    second=$(read_key)
    if [ "$second" != "$first" ]; then
        printf 'That was another key, so the switch key stays %s.\r\n' "$(switch_key)" > /dev/tty
        return 1
    fi
    save_key "$name"
    printf '%s now opens the settings over a running program.\r\n' "$name" > /dev/tty
}

# One key as the terminal sends it: a lone byte, or an escape sequence read until the terminal is quiet.
read_key() {
    stty raw -echo min 1 time 1 < /dev/tty
    dd bs=16 count=1 < /dev/tty 2> /dev/null
}

# Enter, Ctrl-J, text and any key that is not a function key the switch can tell apart are refused with the reason.
refuse_key() {
    case "$1" in
        "$(printf '\033')"*) printf 'Your terminal sends that key in a way the switch cannot tell apart; choose a function key from F1 to F12.\r\n' > /dev/tty ;;
        "$(printf '\r')" | "$(printf '\n')" | '') printf 'Enter and Ctrl-J belong to the program, so they cannot switch.\r\n' > /dev/tty ;;
        *) printf 'Typed text belongs to the program; choose a function key from F1 to F12.\r\n' > /dev/tty ;;
    esac
    exit 1
}

save_key() (
    umask 077
    mkdir -p "$(dirname "$(switch_key_file)")" && printf '%s\n' "$1" > "$(switch_key_file)"
)

main "$@"
