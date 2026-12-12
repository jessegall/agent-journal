#!/bin/sh
# Shared by the project's shell scripts: a lock that only one run holds at a time, kept as a folder naming its process.
#   . scripts/lib/lock.sh

# Takes the lock folder for this process; fails when another live process holds it. A lock whose process is gone
# is taken over.
acquire_lock() {
    if mkdir "$1" 2>/dev/null; then
        echo "$$" > "$1/pid"
        return 0
    fi
    lock_is_held "$1" && return 1
    rm -rf "$1"
    mkdir "$1" && echo "$$" > "$1/pid"
}

# Whether the lock folder names a process that still runs.
lock_is_held() {
    local pid
    pid=$(cat "$1/pid" 2>/dev/null) || return 1
    case $pid in '' | *[!0-9]* | 0) return 1 ;; esac
    kill -0 "$pid" 2>/dev/null
}

drop_lock() {
    rm -rf "$1"
}
