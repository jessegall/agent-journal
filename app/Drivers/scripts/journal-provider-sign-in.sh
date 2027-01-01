#!/bin/sh
# Runs a program with the sign-in the journal lends it, which lies in memory and is removed once the program ends.
#   sh journal-provider-sign-in.sh <folder with sign-in.json and sign-in-at> <command>...
# The journal writes it beside the program's command line, so an image of any age runs it.
set -eu

main() {
    local folder=$1
    shift
    # Not local: the trap reads it after this function has returned.
    local memory=${JOURNAL_SIGN_IN_FOLDER:-/run/journal-sign-in}
    copy=$memory/$$.json
    clear_left_copies "$memory"
    trap 'rm -f -- "$copy"' EXIT
    lend_sign_in "$folder" "$copy"
    # A stop ends the program first, and then this script goes on to remove the copy.
    trap : HUP INT TERM
    "$@"
}

# Removes the copies of programs that are gone, such as one that was killed.
clear_left_copies() {
    local left name
    for left in "$1"/*.json; do
        name=${left##*/}
        kill -0 "${name%.json}" 2> /dev/null || rm -f -- "$left"
    done
}

# Moves the sign-in into memory, readable by this user alone, and links it to where the program reads it. Each run has a
# copy of its own, so one that ends never takes away the copy of another.
lend_sign_in() {
    local source="$1/sign-in.json" copy=$2 target
    target=$(cat "$1/sign-in-at")
    rm -f -- "$copy"
    (umask 077 && cp -- "$source" "$copy")
    chmod 0400 "$copy"
    ln -sfn -- "$copy" "$target"
    # A folder mounted read-only keeps its file, which the journal removes itself.
    rm -f -- "$source" 2> /dev/null || :
}

main "$@"
