# How the waiter reaches Codex: it has no channel, and takes a queued line as a turn of its own.

takes_channel() {
    return 1
}

wake_by_channel() {
    return 1
}

# Codex takes a queued line as a turn of its own once it is idle and its prompt is empty.
wake_by_own_way() {
    local thread
    thread=$(cat "$1/session" 2> /dev/null)
    [ -n "$thread" ] || return 0
    env CODEX_HOME="$1" codex queue --thread "$thread" --message "$(cat "$2")" > /dev/null 2>&1 || return 0
}
