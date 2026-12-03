#!/bin/sh
# Runs journal, journal claude or journal codex in a folder linked to a journal; the stub that runs it passes the
# linking journal's folder in JOURNAL_ORIGIN_FOLDER and this bundle's folder in JOURNAL_BUNDLE.
set -u

main() {
    local origin
    origin=$(read_origin)
    show_binding "$origin" "$@"
}

read_origin() {
    cat "$JOURNAL_ORIGIN_FOLDER/origin"
}

# Terminal chats come with the next release of the launcher; until then it shows what it would start.
show_binding() {
    local origin
    origin=$1
    shift
    printf 'This folder is linked to %s.\n' "$origin"
    printf 'Terminal chats start here in a coming release; the request was: journal %s\n' "$*"
}

main "$@"
