#!/bin/sh
# Keeps the doors on the home network closed on a Mac whose Docker can send what comes in at a door back to that door.
# OrbStack before 2.3 does so at times (https://github.com/orbstack/orbstack/issues/2805): one request then goes round
# until the Mac has no port left, and nothing reaches the journal any more, the hooks of agents included.
#   . scripts/lib/docker-doors.sh

# How long a no holds before Docker is asked again.
CLOSED_DOORS_SECONDS=600

# Prints whether a door may be on the address of this machine: open, closed, or silent while Docker does not answer.
# What Docker said is kept until its app is started or replaced: print_door_answer <folder of the journal>
print_door_answer() {
    local kept=$1/.update/docker-doors mark known='' answer='' asked=0
    if [ "$(uname -s)" != Darwin ]; then
        echo open
        return
    fi
    mark=$(mark_docker_app)
    [ ! -r "$kept" ] || read -r known answer asked < "$kept" || :
    if [ "$known" = "$mark" ]; then
        if [ "$answer" = open ] || [ $(($(date +%s) - ${asked:-0})) -lt "$CLOSED_DOORS_SECONDS" ]; then
            printf '%s\n' "$answer"
            return
        fi
    fi

    answer=$(ask_docker_app)
    [ "$answer" = silent ] || {
        mkdir -p "$1/.update"
        printf '%s %s %s\n' "$mark" "$answer" "$(date +%s)" > "$kept"
    }
    printf '%s\n' "$answer"
}

# Asks which app runs Docker. One that is not known to be safe, or that does not say its version, counts as unsafe.
ask_docker_app() {
    local system
    system=$(docker info --format '{{.OperatingSystem}}' 2> /dev/null) || system=
    case "$system" in
        '') echo silent ;;
        'Docker Desktop') echo open ;;
        OrbStack) if is_safe_orbstack "$(read_orbstack_version)"; then echo open; else echo closed; fi ;;
        *) echo closed ;;
    esac
}

# The version of OrbStack, such as 2.3.2; nothing when it does not say.
read_orbstack_version() {
    orbctl version 2> /dev/null | sed -n 's/^Version: *\([0-9][0-9]*\.[0-9][0-9]*\).*/\1/p'
}

# Whether the version is 2.3 or newer: is_safe_orbstack <major.minor>
is_safe_orbstack() {
    local major=${1%%.*} minor=${1#*.}
    [ -n "$1" ] || return 1
    [ "$major" -gt 2 ] || { [ "$major" -eq 2 ] && [ "$minor" -ge 3 ]; }
}

# A mark for the app that runs Docker, which changes when it starts, is replaced or gives way to another one.
mark_docker_app() {
    ls -ldLi "$HOME/.orbstack/run/docker.sock" "$HOME/.docker/run/docker.sock" /var/run/docker.sock \
        "$HOME/.docker/config.json" /Applications/OrbStack.app/Contents/Info.plist 2> /dev/null |
        cksum | cut -d ' ' -f 1
}
