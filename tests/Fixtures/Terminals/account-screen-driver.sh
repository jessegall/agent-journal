#!/bin/sh
# Stands in for a driver that stops before it starts, with the screens of a session another account started: a plain Enter
# on the first one closes it. With `unknown` it shows a screen nobody knows, and ends once a key reaches it or after a
# while. With `midturn` it shows that one only once it runs a turn. It writes in RESULT what became of it:
# account-screen-driver.sh [unknown|midturn]
set -u

ARROW_DOWN=$(printf '\033[B')
ENTER=$(printf '\r')

main() {
    stty raw -echo
    if [ "${1:-}" = unknown ]; then
        show_unknown
        return
    fi
    if [ "${1:-}" = midturn ]; then
        : > "$JOURNAL_DISPLAY_FOLDER/started"
        : > "$JOURNAL_DISPLAY_FOLDER/prompted"
        sleep 3
        # As the real programs do, it draws its screen again when its terminal is resized.
        trap draw_unknown WINCH
        show_unknown
        return
    fi
    # Claude runs its first hook before it asks.
    : > "$JOURNAL_DISPLAY_FOLDER/started"
    choose 'This session belongs to another account' 'Exit Claude Code' 'Change login' 'Copy to ada@example.com and continue'
    [ "$CHOSEN" = 'Copy to ada@example.com and continue' ] || finish "closed: $CHOSEN"
    choose 'Copy this session to ada@example.com?' 'Go Back' 'Continue'
    [ "$CHOSEN" = Continue ] || finish "went back"
    : > "$JOURNAL_DISPLAY_FOLDER/prompted"
    finish copied
}

# Shows the lines with the first one chosen until Enter: choose <title> <line...>
choose() {
    local title=$1 at=1 key
    shift
    draw "$title" "$at" "$@"
    while :; do
        key=$(dd bs=8 count=1 2> /dev/null)
        case $key in
            "$ARROW_DOWN") at=$((at % $# + 1)) ;;
            "$ENTER") break ;;
        esac
        draw "$title" "$at" "$@"
    done
    eval "CHOSEN=\${$at}"
}

# Draws as such a program does: the whole screen once, each piece at its own place and with the conversation above it, and
# after a key only the lines that changed.
draw() {
    local title=$1 at=$2 line number=0 row
    shift 2
    if [ "$at" -eq 1 ]; then
        printf '\033[2J\033[H\033]0;Claude Code\007'
        printf '\033[2H\033[48;5;236m❯ \033[mWhat does “Copy this session to ada@example.com?” mean\033[4H⏺ \033[3GIt asks. enter to confirm'
        printf '\033[6H\033[38;5;220m▔▔▔▔▔▔▔▔▔▔▔▔▔▔▔▔▔▔▔▔\r\033[B  \033[1m%s\033[0m' "$title"
        printf '\033[15H  \033[38;5;248menter to confirm · \033[22Gesc to exit\033[m'
        printf '\033_Gi=31,s=1,v=1;AAAA\033\\'
    fi
    for line in "$@"; do
        number=$((number + 1))
        row=$((8 + number))
        if [ "$number" -eq "$at" ]; then
            printf '\033[%sH  \033[36m❯ \033[5G%s\033[0m' "$row" "$line"
        elif [ "$at" -eq 1 ] || [ "$number" -eq $((at - 1)) ]; then
            printf '\033[%sH    \033[m%s' "$row" "$line"
        fi
    done
}

draw_unknown() {
    printf '\033[2J\033[HAccept the new terms?\r\n❯ No\r\n  Yes\r\nenter to confirm\r\n'
}

show_unknown() {
    draw_unknown
    # It waits eight seconds, however its reads end. Only Enter and the arrow count: a test's own terminal sends other
    # bytes, and a read can end at once.
    stty min 0 time 10
    local key end
    end=$(($(date +%s) + 8))
    while [ "$(date +%s)" -lt "$end" ]; do
        key=$(dd bs=8 count=1 2> /dev/null; printf .)
        case ${key%.} in "$ARROW_DOWN" | *"$ENTER"*) finish pressed ;; esac
    done
    finish 'nothing pressed'
}

finish() {
    printf '%s\n' "$1" > "$RESULT"
    exit 0
}

main "$@"
