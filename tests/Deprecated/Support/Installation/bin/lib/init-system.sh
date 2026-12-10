#!/bin/sh
# The init system mocks record zero-delimited argument vectors, UID and status.

record_arguments() {
    local init_system=$1
    shift
    printf '%s\0' "$(id -u)" "$@" '' >> "$STAND_IN/${init_system}-arguments"
}

record_status() {
    printf '%s\n' "$2" >> "$STAND_IN/$1-status"
    return "$2"
}
