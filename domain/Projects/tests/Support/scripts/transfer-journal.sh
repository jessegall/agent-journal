#!/bin/sh
# Stands in for curl in the tests of the project tools: a journal that is asked for one file, README, first still looks
# and packs, and then has it. It writes the arguments and the key it got to the folder SEEN, and refuses every request
# when REFUSES is yes.
set -eu

main() {
    local address= output= argument
    printf '%s\n' "$@" >> "$SEEN/arguments"
    sed -n 's/^header = "Authorization: Bearer \(.*\)"$/\1/p' >> "$SEEN/key"
    for argument in "$@"; do
        [ "$address" != -o ] || output=$argument
        address=$argument
    done
    [ "${REFUSES:-}" != yes ] || exit 22
    case "$address" in
        */projects/transfers) printf 'transfer=moved1\n' ;;
        */done) : > "$SEEN/done" ;;
        */files) send_file "$output" ;;
        *) say_status ;;
    esac
}

# Takes the choice, or gives the archive with the new README.
send_file() {
    [ -n "$1" ] || { : > "$SEEN/chosen"; return 0; }
    printf 'new\n' > "$SEEN/README"
    tar -cf "$1" -C "$SEEN" README
}

# The first question after each step finds the journal at work, the second one finds it done.
say_status() {
    local step=previewing
    [ ! -e "$SEEN/chosen" ] || step=sending
    if [ ! -e "$SEEN/$step" ]; then
        : > "$SEEN/$step"
        [ "$step" != previewing ] || printf 'status=previewing\n'
        [ "$step" != sending ] || printf 'status=sending\n'
    elif [ "$step" = previewing ]; then
        printf 'status=previewed\nchosen\tREADME\t1\n'
    else
        printf 'status=ready\nexpect\tREADME\t%s\n' "$README_NOW"
    fi
}

main "$@"
