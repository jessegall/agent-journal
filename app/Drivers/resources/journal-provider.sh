#!/usr/bin/env bash
# Runs a kept provider: the command the driver owner wrote into the turn's folder (the first argument, or the stdio
# folder itself), with socat's connection as its stdin and stdout, in its working folder, which it first marks trusted.
set -euo pipefail

main() {
    local argv_file="${1:-/run/journal-driver}/argv.json"
    local -a argv
    mapfile -d '' -t argv < <(read_argv "$argv_file")
    journal-trust-folder "$PWD"
    exec "${argv[@]}"
}

# Prints each word of the command followed by a NUL, so a word may hold any character.
read_argv() {
    jq -j '.[] | . + "\u0000"' "$1"
}

main "$@"
