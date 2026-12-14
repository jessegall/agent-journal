#!/bin/sh
# The key that switches between a running program and its settings, kept for this user on this machine: a function key
# from F1 to F12, or off.

# The file that holds the switch key's name.
switch_key_file() {
    printf '%s/journal/switch-key\n' "${XDG_CONFIG_HOME:-$HOME/.config}"
}

# The switch key's name: the one chosen, or F12.
switch_key() {
    local name
    name=$(cat "$(switch_key_file)" 2> /dev/null) || name=
    case "$name" in
        F[1-9] | F1[0-2] | off) printf '%s\n' "$name" ;;
        *) printf 'F12\n' ;;
    esac
}

# The bytes a terminal sends for the function key named.
switch_key_bytes() {
    case "$1" in
        F1) printf '\033OP' ;;
        F2) printf '\033OQ' ;;
        F3) printf '\033OR' ;;
        F4) printf '\033OS' ;;
        F5) printf '\033[15~' ;;
        F6) printf '\033[17~' ;;
        F7) printf '\033[18~' ;;
        F8) printf '\033[19~' ;;
        F9) printf '\033[20~' ;;
        F10) printf '\033[21~' ;;
        F11) printf '\033[23~' ;;
        *) printf '\033[24~' ;;
    esac
}

# The name of the function key whose bytes were read, or nothing for any other key.
switch_key_named() {
    local name
    for name in F1 F2 F3 F4 F5 F6 F7 F8 F9 F10 F11 F12; do
        if [ "$1" = "$(switch_key_bytes "$name")" ]; then
            printf '%s\n' "$name"
            return 0
        fi
    done
    return 1
}
