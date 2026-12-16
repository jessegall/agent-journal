#!/bin/sh
# Stands in for sudo on a walked installer's machine: a password typed once is remembered, and each command it would run
# as administrator is kept in stand-ins/admin-calls and only acted out: Docker installed, started or removed.
set -eu

main() {
    local stand_ins=$HOME/stand-ins
    case "$1" in
        -n) is_remembered "$stand_ins" ;;
        -v) remember_password "$stand_ins" ;;
        *) run_as_admin "$stand_ins" "$@" ;;
    esac
}

is_remembered() {
    [ -f "$1/password-remembered" ]
}

# A refused password is a fault the world names.
remember_password() {
    [ ! -f "$1/password-refused" ] || return 1
    : > "$1/password-remembered"
}

run_as_admin() {
    local stand_ins=$1
    shift
    printf '%s\n' "$*" >> "$stand_ins/admin-calls"
    case "$*" in
        "apt-get install"*docker-ce*) install_docker "$stand_ins" ;;
        apt-get*purge*docker-ce*) rm -f -- "$HOME/bin/docker" ;;
        "systemctl start docker" | "systemctl enable --now docker") start_docker "$stand_ins" ;;
        tee*) cat > /dev/null ;;
    esac
}

# A failed package install is a fault the world names.
install_docker() {
    [ ! -f "$1/docker-install-fails" ] || return 100
    cp "$1/docker" "$HOME/bin/docker"
}

# Docker answers a moment after it is started, as a real engine takes a while.
start_docker() {
    [ -f "$1/docker-stopped" ] || return 0
    (sleep 2 && rm -f -- "$1/docker-stopped") > /dev/null 2>&1 &
}

main "$@"
