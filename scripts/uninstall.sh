#!/bin/sh
# Removes the journal of this folder from the machine: its services with all their data, Docker too when asked and it
# holds nothing else, the folder itself and last the updater service that runs this. Run by the host updater.
set -eu

main() {
    local folder removes_docker project
    folder=$(cd "$(dirname "$0")/.." && pwd -P)
    removes_docker=${1:-no}
    cd "$folder"
    load_libraries
    is_installation "$folder" || exit 1
    project=$(read_setting COMPOSE_PROJECT_NAME)
    hand_over_folder "$folder"
    remove_services
    [ "$removes_docker" != yes ] || remove_docker "$project"
    remove_folder "$folder"
    remove_updater_service "journal-updater-$project"
}

load_libraries() {
    # shellcheck disable=SC1091
    . scripts/lib/settings.sh
    # shellcheck disable=SC1091
    . scripts/lib/docker-removal.sh
}

# Only a folder the installer made is removed: it holds the commit it installed and the services it runs.
is_installation() {
    [ -f "$1/.installed-commit" ] && [ -f "$1/compose.yaml" ]
}

# What the services wrote in the folder is root's, which a user who is not root could not remove.
hand_over_folder() {
    [ "$(id -u)" -ne 0 ] || return 0
    docker compose stop
    docker compose run --rm --no-deps -T --volume "$1:/installation" --entrypoint chown app -R "$(id -u):$(id -g)" /installation
}

# The images the journal built go with its services; those it downloaded stay, as others may use them.
remove_services() {
    docker compose down --volumes --remove-orphans --rmi local
}

# Removes Docker only while it holds nothing else, as it is now, and without asking for a password, as no one is there to
# type one.
remove_docker() {
    local way
    hold_only_journal "$1" && can_remove_docker || return 0
    way=$(find_docker_install_way)
    "remove_${way}_docker" || :
}

remove_folder() {
    cd /
    rm -rf -- "$1"
}

# Removes the updater's service last, as stopping it ends this script.
remove_updater_service() {
    if [ "$(uname -s)" = Darwin ]; then
        remove_launchd_updater "$1"
    else
        remove_systemd_updater "$1"
    fi
}

remove_launchd_updater() {
    local plist
    plist=$HOME/Library/LaunchAgents/nl.agent-journal.$1.plist
    rm -f -- "$plist"
    launchctl remove "nl.agent-journal.$1" > /dev/null 2>&1 || :
}

remove_systemd_updater() {
    local units scope
    if [ "$(id -u)" -eq 0 ]; then
        units=${JOURNAL_SYSTEMD_SYSTEM:-/etc/systemd/system}
        scope=--system
    else
        units=${XDG_CONFIG_HOME:-$HOME/.config}/systemd/user
        scope=--user
    fi
    # Disabled while its file is there, as its link in the start-up folder stays otherwise.
    systemctl "$scope" disable "$1.service" > /dev/null 2>&1 || :
    rm -f -- "$units/$1.service"
    systemctl "$scope" daemon-reload > /dev/null 2>&1 || :
    systemctl "$scope" stop "$1.service" > /dev/null 2>&1 || :
}

main "$@"
