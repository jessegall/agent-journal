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
    write_git_servers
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

# Leads Git to the journal for each server somebody connected, and for no server that is connected no longer. An address
# of SSH goes there too, as no container holds a key for it; it does not name the port of the web.
write_git_servers() {
    local relay='http://journal:54700/git/server' server key written
    git config --global --name-only --get-regexp "^url\\.$relay/" 2> /dev/null | sort -u | while read -r key; do
        git config --global --unset-all "$key"
    done
    for server in ${JOURNAL_GIT_SERVERS:-}; do
        for written in "https://$server/" "git@${server%:*}:" "ssh://git@${server%:*}/"; do
            git config --global --add "url.$relay/$server/.insteadOf" "$written"
        done
    done
}

# Prints the command's words quoted for the shell.
read_argv() {
    HOME=/dev/null jq -r 'map(@sh) | join(" ")' "$1"
}

main "$@"
