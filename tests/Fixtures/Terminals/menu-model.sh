# A made-up program with one menu, without a terminal: its screen follows from the keys that were pressed, which stand in the
# file `keys`. Sourced after menu-navigator.sh by a test. MENU_STAYS=yes keeps the menu there whatever is pressed, and
# ANSWER is what the journal says of any menu. The signs that were sent stand in the file `signs`.

sleep() { :; }

read_screen() {
    local at downs ups enters escapes option number=0
    downs=$(tr -cd B < "$1/keys" | wc -c)
    ups=$(tr -cd A < "$1/keys" | wc -c)
    enters=$(tr -cd '\r' < "$1/keys" | wc -c)
    escapes=$(tr -cd '\033' < "$1/keys" | wc -c)
    if [ "${MENU_STAYS:-}" != yes ] && [ "$((enters + escapes - downs - ups))" -gt 0 ]; then
        printf 'Ready\n'
        return
    fi
    at=$((${MENU_STARTS_AT:-1} + downs - ups))
    [ "$at" -ge 1 ] || at=1
    printf 'Choose a theme\n'
    for option in '1. Auto' '2. Dark' '3. Light' '4. High contrast'; do
        number=$((number + 1))
        [ "$number" -ne "$at" ] || printf '❯ '
        printf '%s\n' "$option"
    done
    printf 'enter to confirm · esc to cancel\n'
}

tell_screen() { printf 'told\n' >> "$TEST_FOLDER/result"; }

send_menu_sign() {
    local lines
    lines=$(cat)
    printf '%s\n' "$lines" >> "$1/signs"
    printf 'Journal-Menu-Choice: %s %s\r\n' "$(name_of_menu "$(print_menu "$(read_screen "$1")")")" "$ANSWER" \
        > "$1/menu.headers"
}

# Prints the keys that were pressed, each by its name.
print_keys() {
    printf '%s' "$(sed -e 's/\x1b\[A/up /g' -e 's/\x1b\[B/down /g' -e 's/\r/enter /g' -e 's/\x1b/escape /g' "$1/keys")"
}
