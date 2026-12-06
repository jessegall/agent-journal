#!/bin/sh
# A factory reset the owner asked for in Settings: every service but the updater and every volume of the installation
# go, so the next update installs the journal as new. The updater, its mirror and the settings files stay.
set -eu

main() {
    local root request account profiles project
    root=${JOURNAL_ROOT:?the updater names the installation folder}
    cd "$root"
    request=storage/installation/reset/requested
    account=storage/installation/reset/account
    [ -f "$request" ] || exit 0
    . scripts/lib/settings.sh
    profiles=$(compose_profiles)
    project=$(read_setting COMPOSE_PROJECT_NAME)
    echo "$(date -u +%FT%TZ) factory reset asked for: removing every service and volume of $project"
    remove_services "$profiles"
    remove_volumes "$project"
    forget_install
    clear_data
    clear_resource_limits
    mv "$request" "$account"
}

# Every service of the installation but the updater, which runs this, stopped and removed with its anonymous volumes.
remove_services() {
    local services
    services=$(docker compose $1 config --services | grep -vx updater) || return 1
    docker compose $1 rm --stop --force --volumes $services
}

# Every named volume of the installation (the database, the agents' own Docker and its containers, the accounts) but
# the updater's mirror, which only holds the repository.
remove_volumes() {
    local volumes
    volumes=$(docker volume ls -q --filter "name=$1_" | grep -vx "$1_updater-mirror") || return 0
    docker volume rm $volumes
}

# With no installed commit the next update installs the newest commit as a new installation.
forget_install() {
    rm -f .installed-commit .failed-commit
}

# The files the journal kept beside its volumes: its outputs, logs and the folders it was asked to bind.
clear_data() {
    rm -rf storage/app/* storage/logs/* project-exports
}

clear_resource_limits() {
    local limits=storage/installation/resources/compose.json
    forget_compose_file "$limits" && rm -f "$limits"
}

main "$@"
