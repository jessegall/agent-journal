#!/bin/sh
# Decides itself what the keys of a screen do.

screen_loop() {
    local key
    key=$(menu_read_key)
    case "$key" in
        escape) return 1 ;;
        interrupt) return 130 ;;
    esac
    [ "$key" = up ] && move_up
}

screen_loop "$@"
