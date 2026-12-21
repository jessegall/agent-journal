#!/usr/bin/env bash
# Runs a kept provider: the command the driver owner wrote into the turn's folder (the first argument, or the stdio
# folder itself), with socat's connection as its stdin and stdout, in its working folder, which it first marks trusted.
set -euo pipefail

main() {
    local argv_file="${1:-/run/journal-driver}/argv.json"
    local -a argv
    [ "$#" -eq 0 ] || write_group "$(dirname "$1")/processes"
    mapfile -d '' -t argv < <(read_argv "$argv_file")
    journal-trust-folder "$PWD"
    write_git_identity
    exec "${argv[@]}"
}

# Writes the turn's process group where journal-process-stop finds it: socat started this script in a session of its own.
write_group() {
    mkdir -p "$1"
    echo "$$" > "$1/turn.group"
}

# Lets the agent commit under the name of its user; a repository that has a name of its own keeps it.
write_git_identity() {
    [ -n "${JOURNAL_GIT_NAME:-}" ] && [ -n "${JOURNAL_GIT_EMAIL:-}" ] || return 0
    git config --global user.name "$JOURNAL_GIT_NAME"
    git config --global user.email "$JOURNAL_GIT_EMAIL"
}

# Prints each word of the command followed by a NUL, so a word may hold any character.
read_argv() {
    jq -j '.[] | . + "\u0000"' "$1"
}

main "$@"
