#!/bin/sh
# Runs one command of a plugin, given as the arguments. FILES holds the plugin's files, INPUT_0, INPUT_1 and so on the
# pieces of its input, and NAMED_0 and so on those of the files of the project the agent named, all as JSON packed with gzip
# and base64; WORK_FOLDER is where they go.
set -eu

main() {
    local folder=${WORK_FOLDER:-/tmp} unpack
    unpack=$(cd "$(dirname "$0")" && pwd)/unpack.php

    : "${INPUT_0:?}"
    print_pieces INPUT | base64 -d | gunzip > "$folder/input.json"

    if [ -n "${NAMED_0:-}" ]; then
        mkdir -p "$folder/named"
        (cd "$folder/named" && print_pieces NAMED | base64 -d | gunzip | php "$unpack")
    fi

    mkdir -p "$folder/plugin"
    cd "$folder/plugin"
    printf '%s' "${FILES:?}" | base64 -d | gunzip | php "$unpack"
    exec "$@"
}

# Prints the pieces under the name after each other.
print_pieces() {
    local number=0 piece
    eval "piece=\${$1_0:-}"

    while [ -n "$piece" ]; do
        printf '%s' "$piece"
        number=$((number + 1))
        eval "piece=\${$1_$number:-}"
    done
}

main "$@"
