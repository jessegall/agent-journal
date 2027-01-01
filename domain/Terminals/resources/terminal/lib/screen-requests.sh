#!/bin/sh
# Reads the journal's screens and sends the choices made on them, with a folder's key or a run's token.

# The section types this command draws, which it names to the journal with each screen it asks for.
DRAWN_SECTIONS=mark,details,header,text,list,button,confirm,notice,field,tabs,progress,keys,steps,space

# Opens the screen the selected menu action names.
action_fetch_menu() {
    show_fetched_screen fetch_action_screen "$1" "$2"
}

# Sends the selected choice and opens the returned screen.
action_post_choice() {
    show_fetched_screen post_action_choice "$1" "$2"
}

# Shows a requested screen at the action's target and keeps the open screen when the journal does not answer.
show_fetched_screen() {
    local request=$1 action=$2 values=$3 folder status=0
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 3
    if "$request" "$action" "$folder/screen.json" "$values"; then
        keep_focus "$folder/screen.json" "$(action_value "$action" button)"
        apply_screen_target "$(action_value "$action" target)" "$folder/screen.json" || status=$?
    else
        status=3
    fi
    rm -rf -- "$folder"
    return "$status"
}

# Reads the next screen from the address in the selected action.
fetch_action_screen() {
    fetch_screen "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" "$(action_value "$1" address)" "$2" 20
}

# Posts the selected action with the open screen and any values typed on it.
post_action_choice() {
    local action=$1 file=$2 typed=${3:+$3.typed}
    post_choice "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" "$(action_value "$action" address)" \
        "$(action_value "$action" screen)" "$(action_value "$action" button)" "$MENU_OPEN" "$file" "$typed"
}

# Puts the screen where the target says, and ends as the open screen goes on from there: a screen shown above it keeps
# the open one when it is left.
apply_screen_target() {
    local status=0
    case "$1" in
        open)
            replace_screen "$2" "$MENU_OPEN"
            return 3
            ;;
        first)
            replace_screen "$2" "$MENU_FIRST"
            return 4
            ;;
        *)
            run_screen "$2" || status=$?
            [ "$status" -gt 1 ] || status=3
            return "$status"
            ;;
    esac
}

# Puts the cursor of the screen on the row of the name when the screen has one, as when a chosen file is marked.
keep_focus() {
    [ -n "$2" ] || return 0
    HOME=/dev/null jq --arg focus "$2" 'if [.sections[] | .items[]? | .key] | index($focus) then . + {focus: $focus} else . end' "$1" \
        > "$1.focused" && mv "$1.focused" "$1"
}

# Reads a screen of at most 64 KiB of JSON into the file, checked by screen-check.jq; a sixth argument of automatic
# says no user asked for it. Ends with 0 when read, 2 for a refused key, 3 for a screen that is gone, 4 for one it
# cannot draw, 5 when asked to wait (seconds in the file's .wait), 6 for an address it does not follow, else 1.
fetch_screen() {
    local origin=$1 key=$2 path=$3 file=$4 deadline=$5 cause=${6:-user} status
    case "$path" in
        /[!/]* | /) ;;
        *) return 6 ;;
    esac
    case "$path" in
        */./* | */../* | */. | */..) return 6 ;;
    esac
    status=$(send_signed "$key" --max-time "$deadline" --max-filesize 65536 --header 'Accept: application/json' \
        --header "Journal-Screen-Sections: $DRAWN_SECTIONS" \
        --header "Journal-Switch-Key: ${JOURNAL_SWITCH_KEY:-F12}" --header "Journal-Time-Zone: $(time_zone)" \
        --header "Journal-Request-Cause: $cause" --header "Journal-Typing: $(print_typing_support)" \
        --dump-header "$file.headers" --output "$file.raw" --write-out '%{http_code} %{content_type}' "$origin$path") ||
        status='000 none'
    case "$status" in
        '200 application/json'*) ;;
        401*) return 2 ;;
        404* | 410*) return 3 ;;
        406*) return 4 ;;
        429* | 503*)
            retry_after "$file.headers" > "$file.wait"
            return 5
            ;;
        *) return 1 ;;
    esac
    [ "$(wc -c < "$file.raw")" -le 65536 ] || return 1
    HOME=/dev/null jq --argjson sections "$(printf '%s' "$DRAWN_SECTIONS" | HOME=/dev/null jq -R 'split(",")')" -f "$JOURNAL_BUNDLE/screen-check.jq" \
        "$file.raw" > "$file" 2> /dev/null || return 1
    rm -f -- "$file.raw" "$file.headers"
}

# The offline screen of this folder's journal: ends with 0 when Try again is chosen and 1 when it is left.
show_offline() {
    local values status=0
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    HOME=/dev/null jq -n --arg journal "${JOURNAL_SERVER_FOLDER##*/}" --arg project "$(basename "$JOURNAL_PROJECT_ROOT")" \
        '{journal: $journal, project: $project}' > "$values"
    run_screen "$JOURNAL_BUNDLE/offline/journal-offline.json" "$values" > /dev/null || status=$?
    rm -f -- "$values"
    return "$status"
}

# Whether the terminal can type a waiting message into the driver: yes where the display runs it under script, as on
# Linux and macOS; no where script is missing and the driver runs plainly.
print_typing_support() {
    if command -v script > /dev/null 2>&1; then
        printf 'yes'
    else
        printf 'no'
    fi
}

# This machine's time zone by its name, such as Europe/Amsterdam, or else its difference with UTC, such as +0200.
time_zone() {
    local name=${TZ:-}
    [ -n "$name" ] || name=$(readlink /etc/localtime 2> /dev/null | sed -n 's|.*/zoneinfo/||p')
    case "$name" in
        '' | *[!A-Za-z0-9_/+-]*) date +%z ;;
        *) printf '%s\n' "$name" ;;
    esac
}

# The seconds a Retry-After header asks for, kept between 2 and 30.
retry_after() {
    local seconds
    seconds=$(tr -d '\r' < "$1" | sed -n 's/^[Rr]etry-[Aa]fter: *\([0-9][0-9]*\)$/\1/p' | head -n 1)
    [ -n "$seconds" ] || seconds=2
    [ "$seconds" -ge 2 ] || seconds=2
    [ "$seconds" -le 30 ] || seconds=30
    printf '%s\n' "$seconds"
}

# The one step that writes a screen file. A screen put in its place by a choice moves the choice counter beside the file
# up; one read again by the refresher names the count it saw when the read began and is dropped, ending with 1, when a
# choice was made since.
replace_screen() {
    local fresh=$1 screen=$2 counted=${3:-} folder
    folder=$(dirname "$screen")
    if [ -z "$counted" ]; then
        count_choice "$folder" || :
    elif [ "$(count_choices "$folder")" != "$counted" ]; then
        rm -f -- "$fresh"
        return 1
    fi
    mv -- "$fresh" "$screen"
}

# How many choices were made on the screen in the folder.
count_choices() {
    cat "$1/choices" 2> /dev/null || printf '0\n'
}

# Counts one more choice made on the screen in the folder.
count_choice() {
    local made
    made=$(count_choices "$1")
    printf '%s\n' "$((made + 1))" > "$1/choices.new" && mv "$1/choices.new" "$1/choices"
}

# A refusal that answers with a screen, such as the start screen with a notice, is kept as the answer's file; any other
# refusal leaves none.
keep_refused_screen() {
    rm -f -- "$1"
    HOME=/dev/null jq --argjson sections "$(printf '%s' "$DRAWN_SECTIONS" | HOME=/dev/null jq -R 'split(",")')" -f "$JOURNAL_BUNDLE/screen-check.jq" \
        "$1.raw" > "$1.refused" 2> /dev/null && mv "$1.refused" "$1"
    rm -f -- "$1.raw" "$1.refused"
    return 0
}

# Sends a choice with the screen's values, and the typed fields given as an eighth argument, and writes the journal's
# answer: a screen or an action. Ends with 7 when the journal refused the choice, leaving the screen it answered with,
# and otherwise as fetch_screen does.
post_choice() {
    local origin=$1 key=$2 address=$3 screen=$4 button=$5 made=$6 file=$7 typed=${8:-} body status
    [ -f "$typed" ] || typed=/dev/null
    body=$(HOME=/dev/null jq -c --arg screen "$screen" --arg button "$button" --slurpfile typed "$typed" \
        '[.sections[] | select(.type == "field") | .field.name] as $names
        | ($typed[0] // {}) as $given
        | {version: "1", screen: $screen, button: $button,
            values: ((.values // {}) + ($given | with_entries(select(.key as $name | $names | any(. == $name)))))}' "$made") ||
        return 1
    status=$(send_signed "$key" --max-time 20 --max-filesize 65536 --header 'Accept: application/json' \
        --header 'Content-Type: application/json' \
        --header "Journal-Screen-Sections: $DRAWN_SECTIONS" \
        --header "Journal-Switch-Key: ${JOURNAL_SWITCH_KEY:-F12}" --header "Journal-Time-Zone: $(time_zone)" \
        --header "Journal-Typing: $(print_typing_support)" --data "$body" --output "$file.raw" \
        --write-out '%{http_code}' "$origin$address") || status=000
    case "$status" in
        200 | 201) ;;
        409 | 422)
            keep_refused_screen "$file"
            return 7
            ;;
        401) return 2 ;;
        406) return 4 ;;
        *) return 1 ;;
    esac
    if HOME=/dev/null jq -e 'has("action")' "$file.raw" > /dev/null 2>&1; then
        mv "$file.raw" "$file"
        return 0
    fi
    HOME=/dev/null jq --argjson sections "$(printf '%s' "$DRAWN_SECTIONS" | HOME=/dev/null jq -R 'split(",")')" -f "$JOURNAL_BUNDLE/screen-check.jq" \
        "$file.raw" > "$file" 2> /dev/null || return 1
    rm -f -- "$file.raw"
}
