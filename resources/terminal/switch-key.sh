#!/bin/sh
# Chooses the key that switches between a running program and its settings: a function key pressed twice, or o for Off.
# Usage: switch-key.sh
set -u

. "$(dirname "$0")/lib/switch-key.sh"
# shellcheck disable=SC1091
. "$(dirname "$0")/lib/texts.sh"

main() {
    local saved_mode first second name
    saved_mode=$(stty -g < /dev/tty) || exit 1
    trap "stty $saved_mode < /dev/tty" 0
    printf '%s\r\n' "$(text_of switch.current key "$(switch_key)")" > /dev/tty
    first=$(read_key)
    if [ "$first" = o ]; then
        save_key off
        printf '%s\r\n' "$(text_of switch.off)" > /dev/tty
        return 0
    fi
    name=$(switch_key_named "$first") || refuse_key "$first"
    printf '%s\r\n' "$(text_of switch.confirm key "$name")" > /dev/tty
    second=$(read_key)
    if [ "$second" != "$first" ]; then
        printf '%s\r\n' "$(text_of switch.kept key "$(switch_key)")" > /dev/tty
        return 1
    fi
    save_key "$name"
    printf '%s\r\n' "$(text_of switch.set key "$name")" > /dev/tty
}

# One key as the terminal sends it: a lone byte, or an escape sequence read until the terminal is quiet.
read_key() {
    stty raw -echo min 1 time 1 < /dev/tty
    dd bs=16 count=1 < /dev/tty 2> /dev/null
}

# Enter, Ctrl-J, text and any key that is not a function key the switch can tell apart are refused with the reason.
refuse_key() {
    case "$1" in
        "$(printf '\033')"*) printf '%s\r\n' "$(text_of switch.unclear)" > /dev/tty ;;
        "$(printf '\r')" | "$(printf '\n')" | '') printf '%s\r\n' "$(text_of switch.enter)" > /dev/tty ;;
        *) printf '%s\r\n' "$(text_of switch.typed)" > /dev/tty ;;
    esac
    exit 1
}

save_key() (
    umask 077
    mkdir -p "$(dirname "$(switch_key_file)")" && printf '%s\n' "$1" > "$(switch_key_file)"
)

main "$@"
