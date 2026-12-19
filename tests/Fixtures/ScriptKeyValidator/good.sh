#!/bin/sh
# Names the key read and lets the screen's bindings say what it does.

read_key() {
    case "$1" in
        "$(printf '\033')") printf 'escape' ;;
        *) printf 'text:%s' "$1" ;;
    esac
}

run_screen_loop() {
    local key state
    key=$(read_key "$1")
    case "$key" in
        interrupt) return 130 ;;
        idle)
            state=$(jq -c --arg key reload \
                -f menu-state.jq) || return 1
            ;;
    esac
    jq -c --arg key "$key" -f menu-state.jq
}

run_screen_loop "$@"
