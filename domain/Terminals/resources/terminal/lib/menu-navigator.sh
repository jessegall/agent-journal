# The menu navigator at the terminal: sends a menu no table knows to the journal, and presses the line it names once that
# menu still stands there. It never types text. Sourced by terminal-display.sh, with start-screens.sh and digest.sh.

# The most keys for one menu, Enter among them.
MENU_KEYS_LIMIT=3

# Sends the screen to the journal, and presses its answer or keeps what menu waits for one; fails when a person has to
# answer: navigate_screen <folder> <screen>
navigate_screen() {
    local menu name encoded
    menu=$(print_menu "$2")
    [ -n "$menu" ] || return 1
    encoded=$(encode_text "$menu")
    name=$(name_of_menu "$menu")
    ! was_menu_pressed "$1" "$name" || return 1
    printf 'header = "Content-Type: text/plain"\ndata = "%s %s"\n' "$encoded" "$(encode_text "$2")" |
        send_menu_sign "$1" || return 1
    follow_menu_answer "$1" "$name" "$(read_menu_answer "$1" "$name")" "$2"
}

# Does what the journal says about the menu; fails when a person has to answer:
#   follow_menu_answer <folder> <name> <answer> <screen>
follow_menu_answer() {
    case "$3" in
        wait) printf '%s\n' "$2" > "$1/menu-waits" ;;
        escape | [1-9] | [1-9][0-9]) press_menu_line "$@" ;;
        *) return 1 ;;
    esac
}

# Presses a later answer, or notifies the chat when a person has to answer. A menu that is gone, or one whose user
# typed since, is left alone: take_later_answer <folder>
take_later_answer() {
    local name='' answer='' screen
    trap - HUP INT TERM WINCH USR1
    sleep "${JOURNAL_SCREEN_SETTLE:-2}"
    read -r name answer < "$1/menu-taken"
    screen=$(read_screen "$1")
    if [ ! "$1/last-key" -nt "$1/menu-waits" ] && [ "$(name_of_menu "$(print_menu "$screen")")" = "$name" ]; then
        follow_menu_answer "$1" "$name" "$answer" "$screen" || tell_screen_once "$1" "$screen"
    fi
    rm -f -- "$1/menu-waits" "$1/menu-taken"
    : > "$1/watch-done"
}

# Moves to the line one key at a time, looks after each, and presses Enter only on that line. Says to the journal whether
# the menu went away; fails when it did not: press_menu_line <folder> <name> <answer> <screen>
press_menu_line() {
    local menu keys=0 move
    menu=$(print_menu "$4")
    : > "$1/menu-pressing"
    printf '%s\n' "$2" >> "$1/menus-pressed"
    while [ "$keys" -lt "$MENU_KEYS_LIMIT" ]; do
        keys=$((keys + 1))
        move=$(print_menu_move "$menu" "$3" "$(read_screen "$1")")
        # The user took over.
        [ ! "$1/last-key" -nt "$1/menu-pressing" ] || return 0
        case "$move" in
            enter) printf '\r' >&3 ;;
            escape) printf '\033' >&3 ;;
            down | up)
                # The last key is for Enter alone.
                [ "$keys" -lt "$MENU_KEYS_LIMIT" ] || break
                if [ "$move" = up ]; then printf '\033[A' >&3; else printf '\033[B' >&3; fi
                sleep 1
                continue
                ;;
            *) break ;;
        esac
        sleep "${JOURNAL_SCREEN_SETTLE:-2}"
        [ -z "$(print_menu_move "$menu" "$3" "$(read_screen "$1")")" ] || break
        rm -f -- "$1/told"
        report_menu "$1" "$2" gone
        return 0
    done
    report_menu "$1" "$2" stays
    return 1
}

# Says what became of the menu; one that went away asks its user nothing any more: report_menu <folder> <name> <result>
report_menu() {
    {
        printf 'header = "Journal-Menu-Result: %s %s"\n' "$2" "$3"
        [ "$3" != gone ] || printf 'header = "Journal-Question-Ended: yes"\n'
    } | send_menu_sign "$1"
}

# Asks for the answer to the menu that waits, where no waiter does that with its own signs, such as before the first hook of
# Claude. The last time no answer means a person: ask_for_menu_answer <folder> <yes for the last time>
ask_for_menu_answer() {
    local name='' answer
    [ -s "$1/menu-waits" ] && ! has_waiter || return 0
    read -r name < "$1/menu-waits"
    printf 'header = "Journal-Menu-Waits: %s"\n' "$name" | send_menu_sign "$1"
    answer=$(read_menu_answer "$1" "$name")
    case "$answer" in
        wait | '')
            [ "$2" = yes ] || return 0
            answer=person
            ;;
    esac
    printf '%s %s\n' "$name" "$answer" > "$1/menu-choice.next"
    mv -f "$1/menu-choice.next" "$1/menu-choice"
}

# Whether a waiter beside the driver signs for this chat.
has_waiter() {
    local waiter=''
    { read -r waiter < "${JOURNAL_CHAT_FOLDER:-}/wake.lock/pid"; } 2> /dev/null || :
    [ -n "$waiter" ] && kill -0 "$waiter" 2> /dev/null
}

# Whether the menu was pressed here since its user last typed or a turn began: was_menu_pressed <folder> <name>
was_menu_pressed() {
    [ -s "$1/menus-pressed" ] || return 1
    if [ "$1/last-key" -nt "$1/menus-pressed" ] || [ "$1/prompted" -nt "$1/menus-pressed" ]; then
        rm -f -- "$1/menus-pressed"
        return 1
    fi
    grep -qxF -- "$2" "$1/menus-pressed"
}

# Prints the lines of the menu the screen ends with, nothing when it ends with none: print_menu <screen>
print_menu() {
    printf '%s\n' "$1" | HOME=/dev/null jq -Rrs -f "$JOURNAL_BUNDLE/lib/screen-menu.jq" 2> /dev/null
}

# Prints the key that brings the menu to its answer, nothing once another screen stands there:
#   print_menu_move <menu> <answer> <screen>
print_menu_move() {
    printf '%s\n' "$3" |
        HOME=/dev/null jq -Rrs --arg menu "$1" --arg answer "$2" -f "$JOURNAL_BUNDLE/lib/screen-menu.jq" 2> /dev/null
}

# Prints the text as base64 on one line.
encode_text() {
    printf '%s' "$1" | base64 | tr -d '\n'
}

# Prints the name by which both sides know the menu.
name_of_menu() {
    encode_text "$1" | sha256_of
}

# Gives a sign with the lines for curl on the input, and keeps the headers of its answer: send_menu_sign <folder>
send_menu_sign() {
    local origin
    . "$JOURNAL_BUNDLE/lib/signed-request.sh"
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE") || return 1
    : > "$1/menu.headers"
    send_signed_lines "${JOURNAL_TOKEN:-}" --fail --max-time 20 --request POST --dump-header "$1/menu.headers" \
        --output /dev/null "$origin/terminal/sessions/sign"
}

# Prints what the journal answered about the menu, nothing when it holds nothing of it: read_menu_answer <folder> <name>
read_menu_answer() {
    local header name answer
    while read -r header name answer; do
        case "$header" in
            [Jj]ournal-[Mm]enu-[Cc]hoice:)
                [ "$name" != "$2" ] || printf '%s' "$answer" | tr -d '\r'
                return 0
                ;;
        esac
    done < "$1/menu.headers"
}
