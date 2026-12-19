#!/bin/sh
# Runs one command of a shell line the journal rewrote; a sender beside it notifies the journal when it started and stopped.
#   journal-command-executor [--detach] <segment id> <program> [arguments...]   (JOURNAL_TOKEN in the environment)
set -u

main() {
    local segment code
    if [ "$1" = --detach ]; then
        shift
        detach_session "$@"
    fi
    segment=$1
    shift
    exec 4>&1
    code=$({ run_command "$@" | start_sender "$segment"; } 3>&1)
    exit "${code:-130}"
}

# Starts the wrapper again in a session of its own where the machine has setsid, so a background segment outlives the
# process group of the line; without setsid it runs in the line's group.
detach_session() {
    if command -v setsid > /dev/null 2>&1; then
        exec setsid "$0" "$@"
    fi
}

# Runs the command as it was written, with the line's own output; its exit code goes to main first, then to the sender.
run_command() {
    local code
    "$@" >&4 3>&- 4>&-
    code=$?
    echo "$code" >&3
    echo "$code"
}

# Leaves the sender running by itself and without the command's output, so nothing that reads the output waits for it.
start_sender() {
    exec 5<&0 3>&- 4>&- > /dev/null 2>&1
    send_signals "$1" <&5 &
}

# Both addresses come from files the image or launcher writes, never from the agent's environment.
send_signals() {
    local address
    if read -r address < "${JOURNAL_SIGNALS_FILE:-/etc/journal/signals}"; then
        add_signals "$1" | socat - "TCP:$address,connect-timeout=2"
    elif read -r address < "${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}"; then
        post_signals "$address/shell-segments/$1"
    fi
}

# Writes both signals on the one connection to the signals Redis, the second once the exit code is read.
add_signals() {
    local code
    printf 'AUTH agent signals\r\n'
    add_signal "$1" started 0
    read -r code && add_signal "$1" stopped "$code"
}

add_signal() {
    printf 'XADD signals MAXLEN ~ 10000 * token %s segment %s signal %s exitCode %s\r\n' \
        "${JOURNAL_TOKEN:-none}" "$1" "$2" "$3"
}

# Sends both signals as requests, from a terminal that cannot reach the signals Redis.
post_signals() {
    local code
    post_signal "$1" started 0
    read -r code && post_signal "$1" stopped "$code"
}

# The bearer reaches curl on its standard input.
post_signal() {
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" | curl -q --config - --silent \
        --max-time 5 --connect-timeout 2 --max-redirs 0 --output /dev/null \
        --data "signal=$2&exitCode=$3&at=$(date +%s)" "$1"
}

main "$@"
