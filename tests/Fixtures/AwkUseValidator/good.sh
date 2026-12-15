#!/bin/sh
# Prints the first column of a list, which awk would print too.

print_first_column() {
    local first rest
    # Read by the shell itself, never awk.
    while read -r first rest; do
        printf '%s\n' "$first"
    done < "$1"
    printf 'no awk here\n' > /dev/null
}

main() {
    print_first_column "${1#awk}"
}

main "$@"
