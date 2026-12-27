# How the waiter reaches Codex: it has no channel, and takes a queued line as a turn of its own.

# What Codex reads only at its start, its hooks among them.
DRIVER_START_FILES='codex-config.toml codex-hooks.json run-with-waiter.sh lib/drivers/codex.sh'

is_channel_open() {
    return 1
}

wake_by_channel() {
    return 1
}

# Codex takes a queued line as a turn of its own once it is idle; it has no thread to queue for before its first turn, and
# holds its queue after an interrupted turn or while a text stands in its prompt. The display then types the line.
start_turn_from_hook() {
    local thread
    thread=$(cat "$1/session" 2> /dev/null)
    [ -n "$thread" ] && ! is_queue_held || return 1
    env CODEX_HOME="$1" codex queue --thread "$thread" --message "$(cat "$2")" > /dev/null 2>&1
}

is_queue_held() {
    is_behind_display || return 1
    [ -s "$JOURNAL_DISPLAY_FOLDER/unsent" ] || [ -e "$JOURNAL_DISPLAY_FOLDER/interrupted" ]
}
