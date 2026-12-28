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
    take_update_lock "$folder"
    project=$(read_setting COMPOSE_PROJECT_NAME)
    if runs_in_cluster "$folder"; then
        load_cluster_libraries
        with_cluster_settings remove_cluster_journal "$folder"
    else
        hand_over_folder "$folder"
        remove_services
        [ "$removes_docker" != yes ] || remove_docker "$project"
    fi
    remove_folder "$folder"
    # Last, as stopping the service ends this script.
    remove_updater_service "journal-updater-$project"
}

load_libraries() {
    # shellcheck disable=SC1091
    . scripts/lib/settings.sh
    # shellcheck disable=SC1091
    . scripts/lib/lock.sh
    # shellcheck disable=SC1091
    . scripts/lib/docker-removal.sh
    # shellcheck disable=SC1091
    . scripts/lib/updater-removal.sh
    # shellcheck disable=SC1091
    . scripts/lib/cluster-journal.sh
    # shellcheck disable=SC1091
    . scripts/lib/cluster-removal.sh
}

# Only a folder the installer made is removed: it holds the commit it installed and the services it runs.
is_installation() {
    [ -f "$1/.installed-commit" ] && [ -f "$1/compose.yaml" ]
}

# Holds the lock of update.sh until this ends, as an update beside it could start the services again; ends here while
# an update holds it. The lock goes with the folder.
take_update_lock() {
    mkdir -p "$1/.update"
    acquire_lock "$1/.update/lock" || exit 3
    drop_lock_at_exit "$1/.update/lock"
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

main "$@"
