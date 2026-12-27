#!/bin/sh
# Puts the journal of this folder back to a bare new installation: removes its services with all their data and starts
# them anew on an empty database. Keeps the folder's settings, backups and project folders. Run by the host updater.
set -eu

main() {
    local folder
    folder=$(cd "$(dirname "$0")/.." && pwd -P)
    cd "$folder"
    load_libraries
    if runs_in_cluster "$folder"; then
        load_cluster_libraries
        reset_cluster_journal "$folder"
    else
        remove_services
        start_services
        prepare_database
    fi
    build_agent_images
}

load_libraries() {
    # shellcheck disable=SC1091
    . scripts/lib/settings.sh
    # shellcheck disable=SC1091
    . scripts/lib/installation.sh
    # shellcheck disable=SC1091
    . scripts/lib/cluster-journal.sh
    # shellcheck disable=SC1091
    . scripts/lib/cluster-removal.sh
}

# Removes the services with their volumes: the database, the logins, the uploads and the agents' daemon with its work.
remove_services() {
    docker compose down --volumes --remove-orphans
}

start_services() {
    docker compose up -d --wait postgres
    docker compose up -d --no-build
}

main "$@"
