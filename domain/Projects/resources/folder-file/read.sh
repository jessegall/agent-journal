#!/bin/sh
# Prints the version of the file $1 on the first line and its text after it; ends with 3 without the file and with 4 when
# it has more than $2 bytes. Runs on a user's machine, which can be a Mac.
set -eu

main() {
    [ -f "$1" ] || exit 3
    [ "$(wc -c < "$1")" -le "$2" ] || exit 4
    print_digest < "$1"
    cat -- "$1"
}

print_digest() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum | cut -c1-64
    else
        shasum -a 256 | cut -c1-64
    fi
}

main "$@"
