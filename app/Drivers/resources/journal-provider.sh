#!/bin/sh
# Runs a kept provider: the command the driver owner wrote into the turn's folder (the first argument, or the stdio
# folder itself), with socat's connection as its stdin and stdout, in its working folder, which it first marks trusted.
set -eu

main() {
    local argv_file="${1:-/run/journal-driver}/argv.json"
    local argv
    [ "$#" -eq 0 ] || prepare_commands "$(dirname "$1")/processes"
    argv=$(read_argv "$argv_file")
    eval "set -- $argv"
    journal-trust-folder "$PWD" "$(dirname "$argv_file")/settings"
    write_git_identity
    exec "$@"
}

# Writes the turn's process group where journal-process-stop finds it: socat started this script in a session of its own.
# What commands of earlier turns left running ends beside the turn.
prepare_commands() {
    export JOURNAL_COMMANDS_FOLDER="$1/commands"
    mkdir -p "$JOURNAL_COMMANDS_FOLDER"
    echo "$$" > "$1/turn.group"
    sh "${JOURNAL_BUNDLE:-/usr/local/share/journal}/end-commands.sh" --left "$1" < /dev/null > /dev/null 2>&1 &
}

# Lets the agent commit under the name of its user; a repository that has a name of its own keeps it.
write_git_identity() {
    [ -n "${JOURNAL_GIT_NAME:-}" ] && [ -n "${JOURNAL_GIT_EMAIL:-}" ] || return 0
    git config --global user.name "$JOURNAL_GIT_NAME"
    git config --global user.email "$JOURNAL_GIT_EMAIL"
}

# Prints the command's words quoted for the shell.
read_argv() {
    jq -r 'map(@sh) | join(" ")' "$1"
}

main "$@"
