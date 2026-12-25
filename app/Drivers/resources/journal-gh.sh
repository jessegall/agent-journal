#!/bin/sh
# Runs the GitHub command line in an agent's container. Its requests go to the journal over a socket of this one run, and
# the journal sends them to GitHub with the account chosen in the chat; no login of GitHub comes in the container.
#   gh [arguments...]   (JOURNAL_TOKEN in the environment, and JOURNAL_PROCESS in a background process)
set -eu

COMMANDS=${JOURNAL_GH_COMMANDS:-/usr/local/lib/gh}
ORIGIN_FILE=${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}

FOLDER=
RELAY=

main() {
    local origin status=0
    [ -n "${JOURNAL_TOKEN:-}" ] || exec "$COMMANDS/gh" "$@"
    read -r origin < "$ORIGIN_FILE"
    trap close EXIT
    trap 'exit 130' INT
    trap 'exit 143' TERM HUP
    FOLDER=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX")
    open_relay "${origin#http://}"
    write_config
    run "$@" || status=$?
    exit "$status"
}

# Takes the requests at the socket to the journal, until this run is over.
open_relay() {
    local tries=0
    socat "UNIX-LISTEN:$FOLDER/socket,fork,mode=600" "TCP:$1" &
    RELAY=$!
    until [ -S "$FOLDER/socket" ]; do
        tries=$((tries + 1))
        [ "$tries" -lt 100 ] || { echo "gh: no connection to the journal" >&2; exit 1; }
        sleep 0.02
    done
}

write_config() {
    printf 'version: "1"\ngit_protocol: https\nprompt: disabled\nhttp_unix_socket: %s\n' "$FOLDER/socket" \
        > "$FOLDER/config.yml"
}

run() {
    PATH="$COMMANDS/git:$PATH" \
        GH_CONFIG_DIR="$FOLDER" \
        GH_TOKEN="${JOURNAL_PROCESS:-journal}:$JOURNAL_TOKEN" \
        GH_NO_UPDATE_NOTIFIER=1 \
        GH_NO_EXTENSION_UPDATE_NOTIFIER=1 \
        GH_PROMPT_DISABLED=1 \
        "$COMMANDS/gh" "$@"
}

close() {
    if [ -n "$RELAY" ]; then
        kill "$RELAY" 2>/dev/null || true
        wait "$RELAY" 2>/dev/null || true
    fi
    [ -z "$FOLDER" ] || rm -rf "$FOLDER"
}

main "$@"
