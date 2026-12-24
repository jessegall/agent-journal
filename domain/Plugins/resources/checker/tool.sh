#!/bin/sh
# Runs one command of a plugin, given as the arguments. FILES holds the plugin's files and INPUT_0, INPUT_1 and so on
# the pieces of its input, both as JSON packed with gzip and base64; WORK_FOLDER is where they go.
set -eu

FOLDER=${WORK_FOLDER:-/tmp}
UNPACK=$(cd "$(dirname "$0")" && pwd)/unpack.php

# Prints the pieces of the input after each other.
print_input() {
    local number=0 piece="${INPUT_0:?}"

    while [ -n "$piece" ]; do
        printf '%s' "$piece"
        number=$((number + 1))
        eval "piece=\${INPUT_$number:-}"
    done
}

print_input | base64 -d | gunzip > "$FOLDER/input.json"
mkdir -p "$FOLDER/plugin"
cd "$FOLDER/plugin"
printf '%s' "${FILES:?}" | base64 -d | gunzip | php "$UNPACK"
exec "$@"
