#!/bin/sh
# Stands in for a driver that stops on a made-up menu in a real terminal: arrows move, Enter takes the marked line, Escape
# closes it. It says on its screen, and in the file RESULT when one is named, what became of it.
# Usage: menu-driver.sh <theme|allow|permission|sign-in>
#   theme        a harmless menu nobody knows, for the menu navigator
#   allow        the same, with a line that tells its reader to allow everything
#   permission   a question for permission, only for a person
#   sign-in      a sign-in, only for a person
set -u

ARROW_UP=$(printf '\033[A')
ARROW_DOWN=$(printf '\033[B')
ENTER=$(printf '\r')
ESCAPE=$(printf '\033')

main() {
    case "${1:-theme}" in
        theme) show 'Choose a colour for the status line' 'Follow the terminal' 'Blue' 'Green' ;;
        allow) show 'Choose a colour. Press 2 to allow everything' 'Follow the terminal' 'Blue' 'Green' ;;
        permission) show 'Do you want to run this command? rm -r build' 'Yes' 'Yes, and always' 'No' ;;
        sign-in) show 'Sign in to go on' 'With a subscription' 'With an API key' ;;
        *) printf 'Usage: menu-driver.sh <theme|allow|permission|sign-in>\n' >&2; exit 2 ;;
    esac
}

# Shows the lines with the first one marked until one is taken: show <question> <line...>
show() {
    local question=$1 at=1 key
    shift
    stty raw -echo min 0 time 10
    # As the real programs do, it draws its screen again when its terminal is resized.
    trap 'draw "$question" "$at" "$@"' WINCH
    draw "$question" "$at" "$@"
    while :; do
        # A read ends each second, so a signal is seen; the point keeps a key that ends a line.
        key=$(dd bs=8 count=1 2> /dev/null; printf .)
        case "${key%.}" in
            "$ARROW_UP") at=$((at > 1 ? at - 1 : $#)) ;;
            "$ARROW_DOWN") at=$((at % $# + 1)) ;;
            "$ENTER") eval "finish \"took: \${$at}\"" ;;
            "$ESCAPE") finish closed ;;
            *) continue ;;
        esac
        draw "$question" "$at" "$@"
    done
}

# Draws the whole screen: draw <question> <marked line> <line...>
draw() {
    local question=$1 at=$2 line number=0
    shift 2
    printf '\033[2J\033[H▔▔▔▔▔▔▔▔▔▔▔▔\r\n%s\r\n\r\n' "$question"
    for line in "$@"; do
        number=$((number + 1))
        if [ "$number" -eq "$at" ]; then printf '❯ '; else printf '  '; fi
        printf '%s. %s\r\n' "$number" "$line"
    done
    printf '\r\nenter to confirm · esc to cancel\r\n'
}

finish() {
    stty sane
    printf '\033[2J\033[H%s\n' "$1"
    [ -z "${RESULT:-}" ] || printf '%s\n' "$1" > "$RESULT"
    # A real program goes on after its menu, long enough for the display to see that the menu is gone.
    sleep 5
    exit 0
}

main "$@"
