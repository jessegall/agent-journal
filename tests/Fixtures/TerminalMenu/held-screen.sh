#!/bin/sh
# Runs two screens' worth of the menu library's entering and leaving in a terminal of its own, held when HELD is yes,
# and keeps what the terminal was sent in the file typescript; with STEP=chosen it draws a screen whose row was chosen,
# and with STEP=press it presses the keys of KEYS, one to a line, on the screen SCREEN filled with VALUES.
set -eu

main() {
    if [ "${IN_TERMINAL:-no}" = no ] && [ "${STEP:-screens}" != enter ] && [ "${STEP:-screens}" != input ] &&
        [ "${STEP:-screens}" != fill ] && [ "${STEP:-screens}" != draw ] && [ "${STEP:-screens}" != sized ] &&
        [ "${STEP:-screens}" != press ] && [ "${STEP:-screens}" != browserless ] && [ "${STEP:-screens}" != repeat ]; then
        export IN_TERMINAL=yes
        script -q -e -c "sh '$0'" "$HOME/typescript" < /dev/null
        exit 0
    fi
    # shellcheck disable=SC1091
    JOURNAL_BUNDLE="$RELEASE/resources/terminal"
    . "$RELEASE/resources/terminal/lib/menu.sh"
    case "${STEP:-screens}" in
        screens) run_two_screens ;;
        held) menu_held run_slow_screens ;;
        stopped) menu_held stop_between_screens ;;
        chosen) draw_chosen_row ;;
        turns) spinner_turns "$STATE_JSON" > "$HOME/result" ;;
        details) printf '%s' "$LOG_TEXT" > "$HOME/steps.log"
            # shellcheck disable=SC1091
            . "$RELEASE/installer/lib/install-menu.sh"
            detail_lines "$HOME/steps.log" journal-fake > "$HOME/result" ;;
        enter) press_enter_on "$RELEASE/installer/menus/$SCREEN.json" ;;
        fill) jq -c --argjson state "$VALUES" -f "$RELEASE/resources/terminal/screen-fill.jq" "$RELEASE/installer/menus/$SCREEN.json" |
            jq -c '[.sections[] | select(.type == "text" or .type == "details") | .lines[]]' > "$HOME/result" ;;
        draw) draw_filled "$RELEASE/installer/menus/$SCREEN.json" ;;
        sized) draw_sized ;;
        press) press_keys "$RELEASE/installer/menus/$SCREEN.json" ;;
        repeat) jq -c --argjson state "$VALUES" -f "$RELEASE/resources/terminal/screen-fill.jq" "$RELEASE/resources/terminal/offline/$SCREEN.json" |
            jq -c '[.sections[] | select(.type == "list") | .items[] | {key, label, line, markLabel}]' > "$HOME/result" ;;
        browserless)
            # A server without a display: no opener answers, so the screen's values learn where to open the address.
            uname() { printf 'Linux\n'; }
            unset DISPLAY WAYLAND_DISPLAY
            printf '{"setup_address": "http://localhost:54700/setup"}\n' > "$HOME/values.json"
            open_state_address '{"type": "open_in_browser", "values": {"value": "setup_address"}}' "$HOME/values.json" ||
                cp "$HOME/values.json" "$HOME/result"
            ;;
        plain) jq -c --argjson state "$VALUES" -f "$RELEASE/resources/terminal/screen-fill.jq" "$RELEASE/installer/menus/$SCREEN.json" |
            jq -r -f "$RELEASE/resources/terminal/screen-plain.jq" > "$HOME/result" ;;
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

# Two screens with a slow reply between them, as a request the journal answers late, on one held screen.
run_slow_screens() {
    local saved
    saved=$(stty -g < /dev/tty)
    menu_enter && menu_restore "$saved" "$(mktemp -d)"
    sleep 0.3
    menu_enter && menu_restore "$saved" "$(mktemp -d)"
}

# One screen, then the script stops, as a step that fails does.
stop_between_screens() {
    local saved
    saved=$(stty -g < /dev/tty)
    menu_enter && menu_restore "$saved" "$(mktemp -d)"
    exit 3
}

# A list whose first row was chosen, drawn without colour, so the row shows the spinner's first frame.
draw_chosen_row() {
    printf '{"screen":{"sections":[{"type":"list","key":"l","items":[{"key":"a","label":"Alpha","line":null}]}]},"focus":"a","pending":true}' |
        jq -r --argjson height 3 --argjson width 40 --arg colors "${COLORS:-no}" --arg glyphs "${GLYPHS:-ascii}" --arg theme "${THEME:-dark}" --argjson tick 0 \
            -f "$RELEASE/resources/terminal/screen-draw.jq" > "$HOME/drawn"
}

# The screen with the values filled in, drawn without colour at 80 by 24, with its escape codes left out.
draw_filled() {
    jq -c --argjson state "$VALUES" -f "$RELEASE/resources/terminal/screen-fill.jq" "$1" |
        jq -c '{screen: ., focus: null}' |
        jq -r --argjson height 24 --argjson width 80 --arg colors "${COLORS:-no}" --arg glyphs "${GLYPHS:-ascii}" --arg theme "${THEME:-dark}" --argjson tick 0 --argjson now 1072 \
            -f "$RELEASE/resources/terminal/screen-draw.jq" |
        if [ "${RAW:-}" = yes ]; then cat; else sed 's/\x1b\[[0-9;]*[A-Za-z]/ /g'; fi > "$HOME/result"
}

# The screen given in SCREEN_JSON with its focus, drawn without colour at WIDTH by HEIGHT, its escape codes left out.
draw_sized() {
    local wide
    wide=$(shows_details "$SCREEN_JSON")
    printf '%s' "$SCREEN_JSON" |
        jq -r --argjson height "$HEIGHT" --argjson width "$WIDTH" --arg colors "${COLORS:-no}" --arg glyphs "${GLYPHS:-ascii}" --arg theme "${THEME:-dark}" --argjson tick 0 \
            --argjson wide "$wide" -f "$RELEASE/resources/terminal/screen-draw.jq" |
        if [ "${RAW:-}" = yes ]; then cat; else sed 's/\x1b\[[0-9;]*[A-Za-z]/ /g'; fi > "$HOME/result"
}

# What pressing Enter on the screen gives back: a choice, or nothing when the screen does not take Enter.
press_enter_on() {
    jq -c --arg key init -f "$RELEASE/resources/terminal/menu-state.jq" "$1" |
        jq -c --arg key enter -f "$RELEASE/resources/terminal/menu-state.jq" |
        jq -c '.result' > "$HOME/result"
}

# Presses each key of KEYS, named as the menu library names it, on the screen filled with VALUES, and writes where the
# cursor stands, what the fields hold and what the screen answered.
press_keys() {
    local state key values=${VALUES:-}
    [ -n "$values" ] || values='{}'
    state=$(jq -c --argjson state "$values" -f "$RELEASE/resources/terminal/screen-fill.jq" "$1" |
        jq -c --arg key init -f "$RELEASE/resources/terminal/menu-state.jq")
    while IFS= read -r key; do
        state=$(printf '%s' "$state" | jq -c --arg key "$key" -f "$RELEASE/resources/terminal/menu-state.jq")
    done << KEYS
$KEYS
KEYS
    printf '%s' "$state" | jq -c '{focus, values, result}' > "$HOME/result"
}

main "$@"
