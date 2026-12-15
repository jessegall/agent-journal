#!/bin/sh
# Prints the first column of a list.

print_first_column() {
    awk '{ print $1 }' "$1"
}

print_sizes() {
    find "$1" -type f -exec stat -c %s {} + | /usr/bin/gawk '{ bytes += $1 } END { print bytes }'
}

main() {
    print_first_column "$1"
    print_sizes "$1"
}

main "$@"
