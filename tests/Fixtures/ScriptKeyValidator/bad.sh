#!/bin/sh
# Decides itself what the keys of a screen do.

run_screen_loop() {
    local key
    key=$(read_key)
    case "$key" in
        escape) return 1 ;;
        interrupt) return 130 ;;
    esac
    [ "$key" = up ] && move_up
}

run_screen_loop "$@"
