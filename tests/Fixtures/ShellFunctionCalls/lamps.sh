#!/bin/sh
# Turns lamps on and off, with words in its texts and arms that look like calls.
set -eu

main() {
    case "$1" in
        turn_blue | turn_red) turn_on "$(find_room)" ;;
        *) turn_off "the user's lamp" "$(find_lamp "$1")" ;;
    esac
}

turn_on() {
    lit_lamps=$((lit_lamps + 1))
    # then turn_green would be a comment
    printf 'if make_light; then %s\n' "$1" | jq -R '(read_light)'
}

main "$@"
