#!/bin/sh
# Stands in for a driver that is typed a line of the journal while its user left "half" unsent: it loses the first Enter,
# takes it, asks a question meanwhile, is typed to, never takes it or rests, as the variable CASE names.
set -u

# Prints what arrives up to the next Enter, without the erased keys and the end of the input.
read_line() {
    local line='' byte
    while byte=$(dd bs=1 count=1 2> /dev/null) && [ "$byte" != "$(printf '\r')" ]; do
        line=$line$byte
    done

    printf '%s' "$line" | tr -d '\004\177'
}

# Prints what arrives until nothing came for so many tenths of a second: read_until_silent <tenths>
read_until_silent() {
    local got='' byte
    stty min 0 time "$1"
    while byte=$(dd bs=1 count=1 2> /dev/null) && [ -n "$byte" ]; do
        got=$got$byte
    done

    stty min 1 time 0
    printf '%s' "$got" | tr -d '\004'
}

# The prompt hook of a driver leaves this file once it took a line.
take_line() {
    : > "$JOURNAL_DISPLAY_FOLDER/prompted"
}

say() {
    printf '%s [%s]\r\n' "$1" "$2"
}

lose_the_first_enter() {
    say got "$(read_line)"
    say again "$(read_line)"
    take_line
    say back "$(read_until_silent 35)"
}

# It listens longer than the next Enter would take.
take_the_first_enter() {
    say got "$(read_line)"
    take_line
    say back "$(read_until_silent 45)"
}

ask_meanwhile() {
    say got "$(read_line)"
    say 'left alone' "$(read_until_silent 35)"
    rm -f "$JOURNAL_DISPLAY_FOLDER/asks"
    say again "$(read_line)"
    take_line
}

be_typed_to() {
    say got "$(read_line)"
    say typed "$(read_until_silent 60)"
    say sent "$(read_line)"
    take_line
    say back "$(read_until_silent 35)"
}

never_take_it() {
    say got "$(read_line)"
    say more "$(read_until_silent 80 | tr '\r' 'E')"
    until [ -s "$TOLD" ]; do sleep 0.1; done
    say told "$(cat "$TOLD")"
}

rest() {
    read_line > /dev/null
    command -p sleep 1
    : > "$STARTED"
    command -p sleep 2.5
    say started "$(command -p paste -sd ' ' - < "$STARTED")"
}

main() {
    stty raw -echo
    # The terminal of a test ends its input at the start: the display is done with that key before "half" is written.
    sleep 1
    printf 'half' > "$JOURNAL_DISPLAY_FOLDER/unsent"
    [ "$CASE" != ask_meanwhile ] || printf 'AskUserQuestion\n' > "$JOURNAL_DISPLAY_FOLDER/asks"
    printf 'work waits' > "$JOURNAL_DISPLAY_FOLDER/wake-line.next"
    mv "$JOURNAL_DISPLAY_FOLDER/wake-line.next" "$JOURNAL_DISPLAY_FOLDER/wake-line"
    "$CASE"
    sleep 0.3
}

main
