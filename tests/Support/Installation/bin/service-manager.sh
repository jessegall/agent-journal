#!/bin/sh
# The manager stand-ins record zero-delimited argument vectors, UID and status.

record_arguments() {
    local manager=$1
    shift
    printf '%s\0' "$(id -u)" "$@" '' >> "$STAND_IN/$manager-arguments"
}

record_status() {
    printf '%s\n' "$2" >> "$STAND_IN/$1-status"
    return "$2"
}
