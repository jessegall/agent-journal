#!/bin/sh
# Runs two screens' worth of the menu library's entering and leaving in a terminal of its own, held when HELD is yes,
# and keeps what the terminal was sent in the file typescript; with STEP=chosen it draws a screen whose row was chosen.
set -eu

main() {
    if [ "${IN_TERMINAL:-no}" = no ] && [ "${STEP:-screens}" != enter ] && [ "${STEP:-screens}" != input ] &&
        [ "${STEP:-screens}" != fill ] && [ "${STEP:-screens}" != draw ]; then
        export IN_TERMINAL=yes
        script -q -e -c "sh '$0'" "$HOME/typescript" < /dev/null
        exit 0
    fi
    # shellcheck disable=SC1091
    JOURNAL_BUNDLE="$RELEASE/resources/terminal"
    . "$RELEASE/resources/terminal/lib/menu.sh"
    case "${STEP:-screens}" in
        screens) run_two_screens ;;
        chosen) draw_chosen_row ;;
        enter) press_enter_on "$RELEASE/installer/menus/$SCREEN.json" ;;
        fill) jq -c --argjson state "$VALUES" -f "$RELEASE/resources/terminal/screen-fill.jq" "$RELEASE/installer/menus/$SCREEN.json" |
            jq -c '[.sections[] | select(.type == "text") | .lines[]]' > "$HOME/result" ;;
        draw) draw_filled "$RELEASE/installer/menus/$SCREEN.json" ;;
        input) jq -r -f "$RELEASE/resources/terminal/screen-plain-input.jq" "$RELEASE/installer/menus/$SCREEN.json" > "$HOME/result" ;;
    esac
}

run_two_screens() {
    local saved
    saved=$(stty -g < /dev/tty)
    [ "${HELD:-no}" = no ] || menu_hold
    menu_enter && menu_restore "$saved" "$(mktemp -d)"
    menu_enter && menu_restore "$saved" "$(mktemp -d)"
    menu_release
}

# A list whose first row was chosen, drawn without colour, so the row shows the spinner's first frame.
draw_chosen_row() {
    printf '{"screen":{"sections":[{"type":"list","key":"l","items":[{"key":"a","label":"Alpha","line":null}]}]},"focus":"a","pending":true}' |
        jq -r --argjson height 3 --argjson width 40 --arg colors no --arg theme dark --argjson tick 0 \
            -f "$RELEASE/resources/terminal/screen-draw.jq" > "$HOME/drawn"
}

# The screen with the values filled in, drawn without colour at 80 by 24, with its escape codes left out.
draw_filled() {
    jq -c --argjson state "$VALUES" -f "$RELEASE/resources/terminal/screen-fill.jq" "$1" |
        jq -c '{screen: ., focus: null}' |
        jq -r --argjson height 24 --argjson width 80 --arg colors no --arg theme dark --argjson tick 0 --argjson now 1072 \
            -f "$RELEASE/resources/terminal/screen-draw.jq" |
        sed 's/\x1b\[[0-9;]*[A-Za-z]/ /g' > "$HOME/result"
}

# What pressing Enter on the screen gives back: a choice, or nothing when the screen does not take Enter.
press_enter_on() {
    jq -c --arg key init -f "$RELEASE/resources/terminal/menu-state.jq" "$1" |
        jq -c --arg key enter -f "$RELEASE/resources/terminal/menu-state.jq" |
        jq -c '.result' > "$HOME/result"
}

main "$@"
