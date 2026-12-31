# How the waiter reaches Claude: through its channel once it took it, else through the exit of its background hook.

. "$JOURNAL_BUNDLE/lib/claude-settings.sh"

# What the lines of a turn without a window hold that says it works or is over, and what it left running. A child of the
# driver itself names its parent, as it goes on after the turn. The line of the end may name its type anywhere.
TURN_LINES='^\{"type":"system","subtype":"(init|background_tasks_changed","tasks":\[\{?)|"parent_tool_use_id":null'
TURN_LINES="$TURN_LINES"'|^\{"(type":"result"|([^t]|t[^y])[a-z_]*":.*"type":"result")'

# Keeps in TURN_STATE whether the turn works or is over, and in TURN_LEFT whether something it started still runs; fails
# on a line that is not one of TURN_LINES: judge_turn_state <line>
judge_turn_state() {
    case $1 in
        *'"tasks":[{') TURN_LEFT=yes ;;
        *'"tasks":[') TURN_LEFT=no ;;
        *init | *null) TURN_STATE=works ;;
        *'"type":"result"') TURN_STATE=over ;;
        *) return 1 ;;
    esac
}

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
