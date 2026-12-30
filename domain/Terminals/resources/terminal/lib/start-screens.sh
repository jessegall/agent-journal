# The screens on which a driver waits for an answer and starts no turn: before it starts, and later when it was given news
# and did nothing with it. A screen its driver's file knows is answered by the text of a line, never by its place. Any other
# screen that waits for an answer is told to the chat, and nothing is pressed. Sourced by terminal-display.sh.

# Looks a few times, further apart each time, until the driver starts a turn: watch_screen <folder> <driver process>
watch_screen() {
    local folder=$1 driver=$2 elapsed=0 delay current previous='' is_told=no
    trap - HUP INT TERM WINCH USR1
    for delay in ${JOURNAL_SCREEN_LOOKS:-2 3 5 5 10 10 10 10}; do
        sleep "$delay"
        elapsed=$((elapsed + delay))
        [ ! -e "$folder/prompted" ] && kill -0 "$driver" 2> /dev/null || break
        current=$(read_screen "$folder")
        if answer_screen "$folder" "$current"; then
            answer_next_screens "$folder"
            previous=''
            continue
        fi
        if [ "$is_told" = no ] && [ "$current" = "$previous" ] && [ "$elapsed" -ge "${JOURNAL_SCREEN_TOLD_AFTER:-20}" ] &&
            waits_for_user "$folder" "$current"; then
            tell_screen "$current" && is_told=yes
        fi
        previous=$current
    done
    : > "$folder/watch-done"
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
        jq -Rrs --argjson rows "${rows:-24}" -f "$JOURNAL_BUNDLE/lib/screen-text.jq" 2> /dev/null
}

# Answers a screen the driver's file knows; fails for any other: answer_screen <folder> <screen>
answer_screen() {
    local choice
    command -v print_screen_choice > /dev/null || return 1
    choice=$(print_screen_choice "$2")
    [ -n "$choice" ] && choose_line "$1" "$choice"
}

# An answer can lead to a next question, such as whether the user is sure: answer_next_screens <folder>
answer_next_screens() {
    local step
    for step in 1 2 3; do
        sleep 1
        answer_screen "$1" "$(read_screen "$1")" || return 0
    done
}

# Moves down until the chosen line matches, and only then presses Enter: choose_line <folder> <pattern of the line>
choose_line() {
    local folder=$1 step current
    for step in 1 2 3 4 5 6; do
        current=$(read_screen "$folder")
        if print_chosen_line "$current" | grep -qE "$2"; then
            printf '\r' >&3
            return 0
        fi
        printf '\033[B' >&3
        sleep 1
    done
    return 1
}

print_chosen_line() {
    printf '%s\n' "$1" | grep -E '^(❯|›)' | tail -n 1 | sed -E 's/^(❯|›) *([0-9]+\. *)?//'
}

# A screen that asks for an answer says how to give it. Once the driver runs only its last line counts, as what an agent
# wrote can hold the same words: waits_for_user <folder> <screen>
waits_for_user() {
    local shown=$2
    [ ! -e "$1/started" ] || shown=$(printf '%s\n' "$2" | tail -n 1)
    printf '%s\n' "$shown" |
        grep -qiE 'enter to (confirm|continue|select)|press enter|esc to (exit|cancel)|paste code|login method'
}

# Tells the chat what the screen says, in one line, so it shows that the agent needs its user: tell_screen <screen>
tell_screen() {
    local text origin
    . "$JOURNAL_BUNDLE/lib/signed-request.sh"
    text=$(printf '%s\n' "$1" | tail -n 12 |
        jq -Rrs 'rtrimstr("\n") | gsub("\n"; " / ") | gsub("[\"\\\\[:cntrl:]]"; "") | .[0:600]')
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE") || return 1
    printf 'header = "Journal-Screen-Question: %s"\n' "$text" |
        send_signed_lines "${JOURNAL_TOKEN:-}" --fail --max-time 20 --request POST --output /dev/null \
            "$origin/terminal/sessions/sign"
}
