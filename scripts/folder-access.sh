#!/bin/sh
# Gives the agents' Docker access to the folders the journal asked for, or takes it away again; run it in the installation:
#   ./scripts/folder-access.sh
# It restarts the agents' Docker, so it waits until no agent runs.
set -eu

main() {
    local folder requests bound wanted
    umask 077
    folder=$(installation_folder "$0")
    cd "$folder"
    load_libraries
    requests=project-exports/asked.list
    [ -s "$requests" ] || { echo "No folder waits for access."; exit 0; }
    cp "$requests" project-exports/.handled
    bound=$(read_bound)
    wanted=$(plan_folders "$folder" "$bound")
    if [ "$wanted" != "$bound" ]; then
        wait_for_idle_agents
        apply_folders "$wanted"
    fi
    write_receipts "$wanted"
    echo "The agents' Docker has the folders it was given."
}

installation_folder() {
    (cd "$(dirname "$1")/.." && pwd)
}

load_libraries() {
    local library
    for library in settings folder-access; do
        # shellcheck disable=SC1090
        . "scripts/lib/$library.sh"
    done
}

# The folders given so far, one "<grant> <identity> <path>" a line.
read_bound() {
    [ ! -f project-exports/bound.list ] || cat project-exports/bound.list
}

# The folders the agents' Docker is to have once the requests are handled; a refused request is written down with why.
plan_folders() {
    local installation=$1 action grant path reason
    : > project-exports/.refusals
    printf '%s\n' "$2" | sed '/^$/d' > project-exports/.wanted
    while read -r action grant path; do
        sed -i.bak "/^$grant /d" project-exports/.wanted && rm -f project-exports/.wanted.bak
        [ "$action" = give ] || continue
        if reason=$(require_shareable_folder "$path" "$installation"); then
            printf '%s %s %s\n' "$grant" "$(read_file_identity "$path")" "$path" >> project-exports/.wanted
        else
            printf '%s %s\n' "$grant" "$reason" >> project-exports/.refusals
        fi
    done < project-exports/.handled
    cat project-exports/.wanted
}

# Waits until no agent's container runs in the agents' Docker; a request that was cancelled meanwhile ends the wait.
wait_for_idle_agents() {
    local tries=0
    until [ -z "$(docker compose exec -T agent-docker docker ps -q)" ]; do
        [ -s project-exports/asked.list ] || { rm -f project-exports/status; echo "The request was cancelled."; exit 0; }
        [ "$tries" -lt "${JOURNAL_FOLDER_WAIT_TRIES:-120}" ] || { echo "Agents still run: run this again when they are done." >&2; exit 3; }
        printf 'waiting\n' > project-exports/status
        echo "Waiting until the running agents are done."
        sleep "${JOURNAL_FOLDER_WAIT_SECONDS:-5}"
        tries=$((tries + 1))
    done
}

# Writes the folders into the compose file of the agents' Docker and restarts it; when Docker refuses, the folders it had stay.
apply_folders() {
    [ ! -f project-exports/compose.folders.yaml ] || cp project-exports/compose.folders.yaml project-exports/.compose.folders.before
    write_compose_file "$1" > project-exports/.compose.folders.yaml
    mv -f project-exports/.compose.folders.yaml project-exports/compose.folders.yaml
    use_compose_file
    if ! docker compose up -d --no-deps --wait agent-docker > project-exports/.restart 2>&1; then
        restore_folders
        refuse_given "Docker refused the folder. On a Mac, share it with Docker Desktop under Settings, Resources, File sharing."
        write_refusals
        echo "Docker refused the folder: read why in project-exports/refusal.txt." >&2
        exit 1
    fi
    verify_mounts "$1"
}

# The compose file that gives the agents' Docker each folder at /srv/journal/project-exports/<grant>, and never makes one.
write_compose_file() {
    local grant identity path
    printf '# Written by scripts/folder-access.sh: the folders the owner gave the agents'"'"' Docker.\n'
    printf 'services:\n    agent-docker:\n'
    if [ -z "$1" ]; then
        printf '        volumes: []\n'
        return 0
    fi
    printf '        volumes:\n'
    printf '%s\n' "$1" | while read -r grant identity path; do
        printf '            - type: bind\n              source: "%s"\n              target: /srv/journal/project-exports/%s\n' "$path" "$grant"
        printf '              bind:\n                  create_host_path: false\n'
    done
}

# Compose reads the folders' file beside its own from then on.
use_compose_file() {
    [ "$(read_setting COMPOSE_FILE)" = compose.yaml:project-exports/compose.folders.yaml ] && return 0
    set_setting COMPOSE_FILE compose.yaml:project-exports/compose.folders.yaml
}

# Puts back the folders the agents' Docker had, and starts it with them.
restore_folders() {
    if [ -f project-exports/.compose.folders.before ]; then
        mv -f project-exports/.compose.folders.before project-exports/compose.folders.yaml
    else
        write_compose_file '' > project-exports/compose.folders.yaml
    fi
    docker compose up -d --no-deps --wait agent-docker > /dev/null 2>&1 || true
}

# Each folder now given shows inside the agents' Docker at its place.
verify_mounts() {
    local grant identity path
    printf '%s\n' "$1" | sed '/^$/d' | while read -r grant identity path; do
        docker compose exec -T agent-docker test -d "/srv/journal/project-exports/$grant" ||
            { echo "The folder of $grant does not show in the agents' Docker." >&2; exit 1; }
    done
}

# Writes the given folders down for the journal to read, and the refusals with why.
refuse_given() {
    local action grant path
    while read -r action grant path; do
        [ "$action" = give ] && printf '%s %s\n' "$grant" "$1" >> project-exports/.refusals
    done < project-exports/.handled
}

write_receipts() {
    printf '%s\n' "$1" | sed '/^$/d' > project-exports/.bound.list
    mv -f project-exports/.bound.list project-exports/bound.list
    write_refusals
    clear_handled
}

write_refusals() {
    mv -f project-exports/.refusals project-exports/refusal.txt
}

# Drops the requests this run handled; one that came in meanwhile stays for the next run.
clear_handled() {
    grep -vxF -f project-exports/.handled project-exports/asked.list > project-exports/.asked.list || true
    mv -f project-exports/.asked.list project-exports/asked.list
    rm -f project-exports/.handled project-exports/.wanted project-exports/status project-exports/.restart project-exports/.compose.folders.before
}

main "$@"
