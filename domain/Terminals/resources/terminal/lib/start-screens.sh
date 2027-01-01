# Answers the screens a driver waits on, before it starts and after news it did nothing with: by the words of a line its
# table knows, never by its place. The menu navigator answers another menu; what is left is sent to the chat, and a silent driver is looked at again
# after a minute. Sourced by terminal-display.sh.

# Looks a few times, further apart each time, until the driver starts a turn: watch_screen <folder> <driver process>
watch_screen() {
    local folder=$1 driver=$2 elapsed=0 delay current previous='' is_told=no
    trap - HUP INT TERM WINCH USR1
    for delay in ${JOURNAL_SCREEN_LOOKS:-2 3 5 5 10 10 10 10}; do
        sleep "$delay"
        elapsed=$((elapsed + delay))
        [ ! -e "$folder/prompted" ] && kill -0 "$driver" 2> /dev/null || break
        current=$(read_screen "$folder")
        [ "$current" = "$previous" ] || ! leave_refused_login "$folder" "$current" start || break
        # A screen that stood still was already found to have no answer.
        if [ "$current" != "$previous" ] && answer_screen "$folder" "$current"; then
            answer_next_screens "$folder"
            previous=''
            continue
        fi
        if [ "$is_told" = no ] && [ "$current" = "$previous" ] && [ "$elapsed" -ge "${JOURNAL_SCREEN_TOLD_AFTER:-20}" ] &&
            waits_for_user "$folder" "$current"; then
            tell_screen_once "$folder" "$current" && is_told=yes
        fi
        previous=$current
    done
    : > "$folder/watch-done"
}

# Counts how long the driver has printed nothing and nobody typed, and leaves the file `stood` once, after the fourth
# check in a row. It starts no program: check_standing_screen <folder>
check_standing_screen() {
    local terminal=''
    [ -n "${JOURNAL_SCREEN_DRIVER:-}" ] && [ -s "$1/tty" ] && [ ! -e "$1/watching" ] || return 0
    read -r terminal < "$1/tty"
    # A look draws the screen again, which is no sign that the driver went on.
    if [ "${STANDING_SETTLES:-no}" = yes ] || [ ! -e "$1/quiet-since" ]; then
        STANDING_SETTLES=no
        : > "$1/quiet-since"
        return 0
    fi
    [ ! "$1/last-key" -nt "$1/quiet-since" ] || rm -f "$1/told"
    if [ "$terminal" -nt "$1/quiet-since" ] || [ "$1/last-key" -nt "$1/quiet-since" ]; then
        STANDING_CHECKS=0
        : > "$1/quiet-since"
        return 0
    fi
    STANDING_CHECKS=$((${STANDING_CHECKS:-0} + 1))
    case "$STANDING_CHECKS" in
        4)
            STANDING_SETTLES=yes
            : > "$1/stood"
            ;;
        6 | 8) [ ! -s "$1/menu-waits" ] || ask_for_menu_answer "$1" no & ;;
        10) [ ! -s "$1/menu-waits" ] || ask_for_menu_answer "$1" yes & ;;
    esac
}

# Reads the screen that has stood still once the driver drew it again: look_at_standing_screen <folder>
look_at_standing_screen() {
    trap - HUP INT TERM WINCH USR1
    sleep "${JOURNAL_SCREEN_SETTLE:-2}"
    handle_standing_screen "$1" "$(read_screen "$1")"
    : > "$1/watch-done"
}

# What is done once the same screen has stood for a minute: a known menu is answered, and any other whose last line asks
# for an answer goes to the menu navigator, or to the chat when a person has to answer:
#   handle_standing_screen <folder> <screen>
handle_standing_screen() {
    [ ! -e "$1/prompted" ] || ! leave_refused_login "$1" "$2" turn || return 0
    if answer_screen "$1" "$2"; then
        answer_next_screens "$1"
        return 0
    fi
    [ ! -e "$1/asks" ] && is_asking_line "$(printf '%s\n' "$2" | tail -n 1)" || return 0
    navigate_screen "$1" "$2" || tell_screen_once "$1" "$2"
}

# Ends a driver whose login is refused, once the journal says that its agent has another account to go back to; the journal
# command around it goes back. Fails for any other screen: leave_refused_login <folder> <screen> <start|turn>
leave_refused_login() {
    [ -d "${JOURNAL_CHAT_FOLDER:-}" ] && shows_refused_login "$2" "$3" && may_go_back || return 1
    : > "$JOURNAL_CHAT_FOLDER/login-refused"
    : > "$1/disconnected"
}

# Whether the screen says so in the words of the driver's table: anywhere as it starts, and later only as the newest
# message, as an agent can write the same words: shows_refused_login <screen> <start|turn>
shows_refused_login() {
    [ -f "${SCREEN_MENUS:-}" ] || return 1
    printf '%s\n' "$1" | HOME=/dev/null jq -eRs --slurpfile table "$SCREEN_MENUS" --arg place "$2" '
        $table[0].refused_login as $known
        | (split("\n") | map(ascii_downcase | sub("^[^a-z(]+"; "") | select(. != ""))) as $lines
        | if $known == null then false
          elif $place == "start" then $lines | join(" ") | contains($known.start)
          else any($lines[-4:][]; startswith($known.turn) and contains($known.code)) end' > /dev/null 2>&1
}

# Whether the agent has an account to go back to, as the journal says.
may_go_back() {
    local origin
    . "$JOURNAL_BUNDLE/lib/signed-request.sh"
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE") || return 1
    printf 'header = "Journal-Login-Refused: yes"\n' |
        send_signed_lines "${JOURNAL_TOKEN:-}" --fail --max-time 20 --request POST --output /dev/null \
            --dump-header - "$origin/terminal/sessions/sign" | grep -qi '^journal-way-back: yes'
}

# Gives the driver a moment to start a turn with its news, and has the display look when it did not: ask_for_look <folder>
ask_for_look() {
    trap - HUP INT TERM WINCH USR1
    sleep "${JOURNAL_SCREEN_LOOK_AFTER:-10}"
    [ -e "$1/prompted" ] || [ ! -d "$1" ] || : > "$1/look"
}

# Prints the lines the driver shows now: read_screen <folder>
read_screen() {
    local rows
    read -r rows _ < "$1/size"
    tail -c 65536 "$1/screen.log" 2> /dev/null |
        HOME=/dev/null jq -Rrs --argjson rows "${rows:-24}" -f "$JOURNAL_BUNDLE/lib/screen-text.jq" 2> /dev/null
}

# Answers a screen the driver's table knows; fails for any other, and while the driver asks a question of its own:
# answer_screen <folder> <screen>
answer_screen() {
    [ -f "${SCREEN_MENUS:-}" ] && [ ! -e "$1/asks" ] && [ -n "$(print_screen_move "$2")" ] && choose_answer "$1"
}

# What to press on the screen, nothing when the table does not answer it: print_screen_move <screen>
print_screen_move() {
    printf '%s\n' "$1" |
        HOME=/dev/null jq -Rrs --slurpfile table "$SCREEN_MENUS" -f "$JOURNAL_BUNDLE/lib/screen-answer.jq" 2> /dev/null
}

# An answer can lead to a next question, such as whether the user is sure: answer_next_screens <folder>
answer_next_screens() {
    local step
    for step in 1 2 3; do
        sleep 1
        answer_screen "$1" "$(read_screen "$1")" || return 0
    done
}

# Moves down until the answer is chosen, and only then presses Enter: choose_answer <folder>
choose_answer() {
    local step
    for step in 1 2 3 4 5 6; do
        case $(print_screen_move "$(read_screen "$1")") in
            enter)
                printf '\r' >&3
                return 0
                ;;
            down) printf '\033[B' >&3 ;;
            *) return 1 ;;
        esac
        sleep 1
    done
    return 1
}

# A screen that asks for an answer says how to give it. Once the driver runs only its last line counts, as what an agent
# wrote can hold the same words: waits_for_user <folder> <screen>
waits_for_user() {
    local shown=$2
    [ ! -e "$1/started" ] || shown=$(printf '%s\n' "$2" | tail -n 1)
    is_asking_line "$shown"
}

# Whether the text says how to answer: is_asking_line <text>
is_asking_line() {
    printf '%s\n' "$1" |
        grep -qiE 'enter (to )?(confirm|continue|select)|press enter|esc to (exit|cancel)|paste code|login method'
}

# Sends the chat a screen it did not get since the user last typed: tell_screen_once <folder> <screen>
tell_screen_once() {
    local told=''
    [ ! -e "$1/told" ] || told=$(cat "$1/told")
    [ "$2" != "$told" ] || return 0
    tell_screen "$2" && printf '%s' "$2" > "$1/told"
}

# Sends the chat what the screen says, in one line, so it shows that the agent needs its user: tell_screen <screen>
tell_screen() {
    local text origin
    . "$JOURNAL_BUNDLE/lib/signed-request.sh"
    text=$(printf '%s\n' "$1" | tail -n 12 |
        HOME=/dev/null jq -Rrs 'rtrimstr("\n") | gsub("\n"; " / ") | gsub("[\"\\\\[:cntrl:]]"; "") | .[0:600]')
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE") || return 1
    printf 'header = "Journal-Screen-Question: %s"\n' "$text" |
        send_signed_lines "${JOURNAL_TOKEN:-}" --fail --max-time 20 --request POST --output /dev/null \
            "$origin/terminal/sessions/sign"
}
