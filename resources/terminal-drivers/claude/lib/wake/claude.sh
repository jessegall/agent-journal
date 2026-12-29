# How the waiter reaches Claude: through its channel once it took it, else through the exit of its background hook.

. "$JOURNAL_BUNDLE/lib/claude-settings.sh"

# The settings Claude reads only at its start, and the files of the channel that runs beside it.
DRIVER_START_SETTINGS='journal-mcp.json CLAUDE.md channel-mcp.json'
DRIVER_CHANNEL_FILES='claude-channel.json journal-channel.sh'

# Claude takes changed settings while it runs: renew_settings <chat folder>
renew_settings() {
    renew_claude_settings "$1"
}

# The channel beside Claude says it is open once Claude took it.
is_channel_open() {
    [ -f "$1/channel-open" ]
}

# The channel passes the line on to Claude; it is written whole before the channel can see it.
wake_by_channel() {
    cp "$2" "$1/channel-line.next"
    mv "$1/channel-line.next" "$1/channel-line"
}

# Claude starts a turn with what a background hook writes to its error output when the hook ends with 2.
start_turn_from_hook() {
    cat "$2" >&2
    exit 2
}
