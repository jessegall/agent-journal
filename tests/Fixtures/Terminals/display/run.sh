#!/bin/sh
# Runs a driver behind the terminal display in a terminal of its own and prints all that terminal showed, ending as the
# display does. With KEYS=switch the switch key is pressed once the driver writes, with KEYS=paste a text holding its
# bytes is pasted, with KEYS=around text is typed on both sides of the switch key, with KEYS=typing half a line is
# typed and left unsent, with KEYS=editing as well but corrected and followed by a function key and a terminal's reply, with
# KEYS=escape Escape is pressed; otherwise no key is ever pressed.
# Usage: run.sh <folder with the client> <driver>
set -u

main() {
    local client=$1 driver=$2 status=0
    mkfifo "$client/keys"
    exec 3<> "$client/keys"
    [ "${KEYS:-none}" = none ] || send_keys "$client" &
    script -q -e -c "sh '$client/lib/terminal-display.sh' sh '$driver' '$client'" /dev/null <&3 || status=$?
    exit "$status"
}

send_keys() {
    until [ -e "$1/started" ]; do sleep 0.1; done
    case "$KEYS" in
        switch) printf '\033[24~' >&3 ;;
        paste) printf '\033[200~before\033[24~after\033[201~' >&3 ;;
        around) printf 'typed\033[24~more' >&3 ;;
        typing) printf 'half' >&3 ;;
        editing) printf 'hals\177f\033[D\033OQ\033P>|tmux 3.6b\033\\' >&3 ;;
        escape) printf '\033' >&3 ;;
    esac
}

main "$@"
