#!/bin/sh
# The updater's supervisor: brings back each service that stopped or turned unhealthy and each one-shot step that
# failed, a few tries each with a growing pause, then probes the installation again and publishes what it saw as
# storage/installation/faults.json.
set -eu

main() {
    local root state faults
    root=${JOURNAL_ROOT:?the updater names the installation folder}
    state=${JOURNAL_UPDATER_STATE:-/var/lib/journal-updater}/repair
    cd "$root"
    [ -f .installed-commit ] || [ -e .git ] || exit 0
    . scripts/lib/settings.sh
    mkdir -p "$state" storage/installation
    faults=$(find_faults "$state")
    forget_repaired "$faults" "$state"
    repair_faults "$faults" "$state"
    write_unrepaired "$state"
}

# One line for each service that is not as it should be: its name, service or step, and the code of what is wrong.
# The configuration and the container list are two checked probes; a failed or malformed one ends the pass.
find_faults() {
    run_probe "$1" &&
        php .docker/updater/php/service-faults.php "$1/configured.json" "$1/containers.json" "$1/inspected.txt" "$1" "$(repair_tries)"
}

# The complete compose configuration and container list, each written whole by its own checked command.
# The compose configuration, the container list, and each container's service, restarts and last start.
run_probe() {
    local fields='{{index .Config.Labels "com.docker.compose.service"}} {{.RestartCount}} {{.State.StartedAt}}'
    docker compose $(compose_profiles) config --format json > "$1/configured.json" || return
    docker compose $(compose_profiles) ps --all --format json > "$1/containers.json" || return
    docker compose $(compose_profiles) ps --all -q | xargs docker inspect --format "$fields" > "$1/inspected.txt" || return
}

# A service that came back by itself starts with a clean count.
forget_repaired() {
    local tries service
    for tries in "$2"/*.tries; do
        [ -f "$tries" ] || continue
        service=$(basename "$tries" .tries)
        printf '%s\n' "$1" | cut -f1 | grep -qx "$service" || rm -f "$2/$service".*
    done
}

repair_faults() {
    local service kind reason
    printf '%s\n' "$1" | while IFS="$(printf '\t')" read -r service kind reason; do
        [ -z "$service" ] || repair "$service" "$kind" "$reason" "$2"
    done
}

# Tries one service again once its pause is over; the pause doubles with each failed try, and after the last try the
# fault stays for the journal to show.
repair() {
    local tries next now
    tries=$(cat "$4/$1.tries" 2>/dev/null || echo 0)
    next=$(cat "$4/$1.next" 2>/dev/null || echo 0)
    now=$(date +%s)
    [ "$tries" -lt "$(repair_tries)" ] && [ "$now" -ge "$next" ] || return 0
    echo "$(date -u +%FT%TZ) repairing $1: $3"
    if start_again "$1" "$2"; then
        echo "$(date -u +%FT%TZ) repaired $1"
        rm -f "$4/$1".*
        return 0
    fi
    echo $((tries + 1)) > "$4/$1.tries"
    echo $((now + $(repair_pause) * (1 << tries))) > "$4/$1.next"
}

repair_tries() {
    echo "${JOURNAL_REPAIR_TRIES:-5}"
}

repair_pause() {
    echo "${JOURNAL_REPAIR_PAUSE_SECONDS:-60}"
}

# A service is started and waited on until healthy; a step runs again in a new container and must end well.
start_again() {
    local container
    case "$2" in
        service) docker compose $(compose_profiles) up -d --wait --wait-timeout 120 "$1" ;;
        step)
            docker compose $(compose_profiles) up -d --force-recreate --no-deps "$1" &&
                container=$(docker compose $(compose_profiles) ps --all -q "$1") &&
                [ "$(docker wait "$container")" = 0 ] ;;
    esac
}

# Probes the installation again after the repairs and publishes that observation whole; a failed probe leaves the
# previous snapshot in place.
write_unrepaired() {
    run_probe "$1" || return
    php .docker/updater/php/write-faults.php "$1/configured.json" "$1/containers.json" "$1/inspected.txt" "$1" "$(repair_tries)"
}

main "$@"
