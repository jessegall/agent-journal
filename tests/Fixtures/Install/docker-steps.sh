#!/bin/sh
# Runs one of the installer's Docker steps named by STEP with stand-ins for the screens, the user's id, sudo and the
# package commands, so a test sees which screens showed, what ran and what the log holds.
set -eu

# The steps come first, so the stand-ins below take the place of the commands they would run.
# shellcheck disable=SC1091
. "$RELEASE/installer/lib/install-docker.sh"

main() {
    local status=0
    # The password is typed on the terminal, so the step runs in one of its own, and what it prints goes through files.
    if [ "${IN_TERMINAL:-no}" = no ]; then
        export IN_TERMINAL=yes
        script -q -e -c "sh '$0' > '$HOME/printed' 2> '$HOME/faults'" /dev/null < /dev/null > /dev/null || status=$?
        cat "$HOME/printed"
        cat "$HOME/faults" >&2
        exit "$status"
    fi
    case "$STEP" in
        rights) gain_admin_rights "$RELEASE" "Docker is installed, which needs your password once." ;;
        engine) set_up_docker_engine apt ubuntu "$HOME/engine.log" ;;
    esac
}

# Stands in for the screen: keeps its name and gives the choice the test named.
screen_choice() {
    basename "$1" .json >> "$HOME/shown"
    printf '%s\n' "${CHOICE:-continue}"
}

docker_work_folder() { printf '%s\n' "$HOME"; }

docker_values() { printf '%s\n' "$1"; }

# The user's id is the one the test names: 0 for root.
id() { printf '%s\n' "${USER_ID:-0}"; }

# Sudo remembers the password only when the test says so; asking for it is kept.
sudo() {
    case "$1" in
        -n) [ "${SUDO_REMEMBERS:-no}" = yes ] ;;
        -v) printf 'password-typed\n' >> "$HOME/ran" ;;
        *) "$@" ;;
    esac
}

add_apt_docker_source() { printf 'source-added-for-%s\n' "$1"; }

install_apt_docker_packages() {
    printf 'packages-installed\n'
    [ "${FAIL_AT:-}" != packages ]
}

systemctl() { printf 'docker-%s\n' "$1"; }

main "$@"
