# How the waiter reaches Claude: through its channel once it took it, else through the exit of its background hook.

# The channel beside Claude says it is open once Claude took it.
takes_channel() {
    [ -f "$1/channel-open" ]
}

# The channel passes the line on to Claude; it is written whole before the channel can see it.
wake_by_channel() {
    cp "$2" "$1/channel-line.next"
    mv "$1/channel-line.next" "$1/channel-line"
}

# Claude starts a turn with what a background hook writes to its error output when the hook ends with 2.
wake_by_own_way() {
    cat "$2" >&2
    exit 2
}
