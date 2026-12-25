#!/bin/sh
# Keeps what it found for a moment.

keep_result() {
    local file
    file=$(mktemp -d)
    file=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX")
    rm -rf -- "$file"
}

main() {
    keep_result
}

main "$@"
