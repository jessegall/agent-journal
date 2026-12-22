#!/bin/sh
# Proves that a name on the PATH leads to the expected program and runs it. Prints where the name led to first. An
# expected file that is no path, only a name, asks only that the name is on the PATH.
#   journal-check-program <name> <expected file> [<argument>...]
set -eu

main() {
    local name="$1" expected="$2" found
    shift 2
    found=$(command -v "$name" || true)
    printf '%s\n' "$found"
    require_agent_user
    require_hook_relay
    require_on_path "$found"
    require_expected_file "$found" "$expected"
    exec "$found" "$@"
}

# An agent works as this user, so a program only another user may run is no use.
require_agent_user() {
    [ "$(id -un)" = agent ] || refuse "The image does not run as the agent user."
}

# Without the relay the journal receives nothing of what the agent does.
require_hook_relay() {
    command -v journal-hook > /dev/null || refuse "The image misses the hook relay."
}

require_on_path() {
    [ -n "$1" ] || refuse "The name is not on the PATH."
}

# Another program of the same name earlier on the PATH would run in its place.
require_expected_file() {
    case "$2" in
        /*) [ "$(readlink -f "$1")" = "$(readlink -f "$2")" ] || refuse "The name leads to another program than $2." ;;
    esac
}

refuse() {
    echo "$1" >&2
    exit 1
}

main "$@"
