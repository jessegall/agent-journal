# How the waiter reaches Codex: it has no channel, and takes a queued line as a turn of its own.

is_channel_open() {
    return 1
}

wake_by_channel() {
    return 1
}

# Codex takes a queued line as a turn of its own once it is idle and its prompt is empty; it has no thread to queue for
# before its first turn.
start_turn_from_hook() {
    local thread
    thread=$(cat "$1/session" 2> /dev/null)
    [ -n "$thread" ] || return 1
    env CODEX_HOME="$1" codex queue --thread "$thread" --message "$(cat "$2")" > /dev/null 2>&1
}
