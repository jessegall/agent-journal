#!/bin/sh
# Puts the journal of this folder back to a bare new installation: removes its services with all their data and starts
# them anew on an empty database. Keeps the folder's settings, backups and project folders. Run by the host updater.
set -eu

main() {
    local folder
    folder=$(cd "$(dirname "$0")/.." && pwd -P)
    cd "$folder"
    load_libraries
    take_update_lock "$folder"
    if runs_in_cluster "$folder"; then
        load_cluster_libraries
        with_cluster_settings reset_cluster_journal "$folder"
    else
        remove_services
        forget_unfinished_update
        start_services
        prepare_viewer_login
        prepare_database
    fi
    make_agent_images
    build_agent_images
}

load_libraries() {
    # shellcheck disable=SC1091
    . scripts/lib/settings.sh
    # shellcheck disable=SC1091
    . scripts/lib/random.sh
    # shellcheck disable=SC1091
    . scripts/lib/artifact-viewer.sh
    # shellcheck disable=SC1091
    . scripts/lib/demos.sh
    # shellcheck disable=SC1091
    . scripts/lib/installation.sh
    # shellcheck disable=SC1091
    . scripts/lib/lock.sh
    # shellcheck disable=SC1091
    . scripts/lib/cluster-journal.sh
    # shellcheck disable=SC1091
    . scripts/lib/cluster-removal.sh
}

# Holds the lock of update.sh until this ends, as an update beside it would put the erased data back; ends here while
# an update holds it.
take_update_lock() {
    mkdir -p "$1/.update"
    acquire_lock "$1/.update/lock" || exit 3
    drop_lock_at_exit "$1/.update/lock"
}

# Removes the services with their volumes: the database, the logins, the uploads and the agents' daemon with its work.
remove_services() {
    docker compose down --volumes --remove-orphans
}

# Forgets the dump of an update that was cut off, as the next update would put the erased database back from it.
forget_unfinished_update() {
    rm -f .update/work/dump
}

start_services() {
    docker compose up -d --wait postgres
    prepare_demo_sockets docker compose
    docker compose up -d --no-build
}

main "$@"
