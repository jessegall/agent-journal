#!/bin/sh
# What the journal has yet to note of a change that already holds, kept until it did: a file each, with the words of the
# artisan command that notes it, one a line. Sourced after cluster-journal.sh, which has run_in_app.

UNNOTED_FOLDER=.update/unnoted

# keep_record <name> <word>...
keep_record() {
    local name=$1
    shift
    mkdir -p "$UNNOTED_FOLDER"
    printf '%s\n' "$@" > "$UNNOTED_FOLDER/$name.new"
    mv -f "$UNNOTED_FOLDER/$name.new" "$UNNOTED_FOLDER/$name"
}

has_records() {
    local record
    for record in "$UNNOTED_FOLDER"/*; do
        [ ! -f "$record" ] || return 0
    done
    return 1
}

# Has the journal note each record and forgets those it did; fails while one is left.
note_records() {
    local record left=0
    for record in "$UNNOTED_FOLDER"/*; do
        [ -f "$record" ] || continue
        # The words are plain, so they split into arguments.
        # shellcheck disable=SC2046
        if run_in_app php artisan $(cat "$record") < /dev/null; then
            rm -f "$record"
        else
            left=1
        fi
    done
    return "$left"
}
