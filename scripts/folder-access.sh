#!/bin/sh
# Gives the agents' Docker access to the folders the journal asked for, or takes it away again; run it in the installation:
#   ./scripts/folder-access.sh
# It restarts the agents' Docker, so it waits until no agent runs.
set -eu

main() {
    local folder
    umask 077
    folder=$(find_installation_folder "$0")
    cd "$folder"
    load_libraries
    return_claimed
    has_requests || { print_text access.none_waiting; exit 0; }
    while has_requests; do
        settle_requests "$folder"
    done
    print_text access.given
}

# Gives and takes the folders as they are asked for once no agent runs; a request is claimed first, so one that is
# cancelled or made later is never mistaken for it.
settle_requests() {
    local bound wanted requests
    bound=$(read_bound)
    requests=$(list_files request)
    if [ "$(plan_folders "$1" "$bound" "$requests")" != "$bound" ]; then
        wait_for_idle_agents
        requests=$(list_files request)
    fi
    claim_requests "$requests"
    confirm_claimed
    wanted=$(plan_folders "$1" "$bound" "$(list_files claimed)")
    [ "$wanted" = "$bound" ] || apply_folders "$wanted"
    write_receipts "$wanted"
}

# The files of that name in the folder shared with the journal, which hold one request each: "<name>.<grant>".
list_files() {
    ls project-exports | grep "^$1\\." || :
}

has_requests() {
    [ -n "$(list_files request)" ]
}

claim_requests() {
    local file
    for file in $1; do
        mv -f "project-exports/$file" "project-exports/claimed.${file#request.}" 2> /dev/null || :
    done
}

# Names each folder that is asked for, and asks about it in a terminal; one the user does not want is refused.
confirm_claimed() {
    local file action grant path
    for file in $(list_files claimed); do
        read -r action grant path < "project-exports/$file" || continue
        [ "$action" = give ] || continue
        print_text access.wanted folder "$path"
        [ -t 0 ] || continue
        confirm_folder || printf 'decline %s %s\n' "$grant" "$path" > "project-exports/$file"
    done
}

# Whether the user answers the question on the screen with yes.
confirm_folder() {
    local reply
    printf '%s ' "$(print_text access.confirm)"
    read -r reply || return 1
    case "$reply" in [yY]*) return 0 ;; esac
    return 1
}

# Gives back the requests a run claimed and did not finish; a newer request for the same folder stays in its place.
return_claimed() {
    local file grant
    for file in $(list_files claimed); do
        grant=${file#claimed.}
        if [ -e "project-exports/request.$grant" ]; then
            rm -f "project-exports/$file"
        else
            mv -f "project-exports/$file" "project-exports/request.$grant"
        fi
    done
}

# The lines of the request files, "give <grant> <path>", "take <grant>" or, once the user said no, "decline <grant> <path>".
read_requests() {
    local file
    for file in $1; do
        cat "project-exports/$file" 2> /dev/null || :
    done
}

find_installation_folder() {
    (cd "$(dirname "$1")/.." && pwd)
}

load_libraries() {
    local library
    for library in settings folder-access; do
        # shellcheck disable=SC1090
        . "scripts/lib/$library.sh"
    done
    # shellcheck disable=SC1091
    . resources/terminal/lib/texts.sh
}

# The folders given so far, one "<grant> <identity> <path>" a line.
read_bound() {
    [ ! -f project-exports/bound.list ] || cat project-exports/bound.list
}

# The folders the agents' Docker is to have once the named requests are settled; a refused request is written down with why.
plan_folders() {
    local installation=$1 action grant path reason
    : > project-exports/.refusals
    printf '%s\n' "$2" | sed '/^$/d' > project-exports/.wanted
    read_requests "$3" | while read -r action grant path; do
        sed -i.bak "/^$grant /d" project-exports/.wanted && rm -f project-exports/.wanted.bak
        [ "$action" != decline ] || printf '%s %s\n' "$grant" "$(print_text access.declined)" >> project-exports/.refusals
        [ "$action" = give ] || continue
        if reason=$(require_shareable_folder "$path" "$installation" && require_separate_folder "$path"); then
            printf '%s %s %s\n' "$grant" "$(read_file_identity "$path")" "$path" >> project-exports/.wanted
        else
            printf '%s %s\n' "$grant" "$reason" >> project-exports/.refusals
        fi
    done
    cat project-exports/.wanted
}

# Fails with why for a folder inside or around one the agents already have: an agent could put a link in place of the inner
# one, and the server would follow it at the next start.
require_separate_folder() {
    local held
    { read_setting JOURNAL_PROJECTS_FOLDER; cut -d ' ' -f 3- project-exports/.wanted; } | while IFS= read -r held; do
        [ -n "$held" ] && [ "$held" != "$1" ] && overlap_folders "$1" "$held" || continue
        print_text access.nested folder "$held"
        return 1
    done
}

# Waits until no agent's container runs in the agents' Docker; a request that was cancelled meanwhile ends the wait.
wait_for_idle_agents() {
    local tries=0
    until is_idle; do
        has_requests || { rm -f project-exports/status; print_text access.cancelled; exit 0; }
        [ "$tries" -lt "${JOURNAL_FOLDER_WAIT_TRIES:-120}" ] || { print_text access.agents_run >&2; exit 3; }
        printf 'waiting\n' > project-exports/status
        print_text access.waiting
        sleep "${JOURNAL_FOLDER_WAIT_SECONDS:-5}"
        tries=$((tries + 1))
    done
}

# Whether no agent's container runs: the agents' Docker says so, or does not run itself. One that cannot say is not idle.
is_idle() {
    local service containers
    service=$(docker compose ps -q --status running agent-docker) || return 1
    [ -n "$service" ] || return 0
    containers=$(docker compose exec -T agent-docker docker ps -q) || return 1
    [ -z "$containers" ]
}

# Writes the folders into the compose file of the agents' Docker and restarts it; when Docker refuses, the folders it had stay.
apply_folders() {
    [ ! -f project-exports/compose.folders.yaml ] || cp project-exports/compose.folders.yaml project-exports/.compose.folders.before
    write_compose_file "$1" > project-exports/.compose.folders.yaml
    mv -f project-exports/.compose.folders.yaml project-exports/compose.folders.yaml
    use_compose_file
    if ! docker compose up -d --no-deps --wait agent-docker > project-exports/.restart 2>&1; then
        restore_folders
        refuse_given "$(print_text access.refused_mac)"
        write_refusals
        return_claimed
        print_text access.refused >&2
        exit 1
    fi
    verify_mounts "$1"
}

# The compose file that gives the agents' Docker each folder at /srv/journal/project-exports/<grant>, and never makes one.
write_compose_file() {
    local grant identity path
    printf '# %s\n' "$(print_text access.file_header)"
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
    add_compose_file project-exports/compose.folders.yaml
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
            { print_text access.not_shown grant "$grant" >&2; exit 1; }
    done
}

# Writes the given folders down for the journal to read, and the refusals with why.
refuse_given() {
    local action grant path
    read_requests "$(list_files claimed)" | while read -r action grant path; do
        [ "$action" != give ] || printf '%s %s\n' "$grant" "$1" >> project-exports/.refusals
    done
}

write_receipts() {
    printf '%s\n' "$1" | sed '/^$/d' > project-exports/.bound.list
    mv -f project-exports/.bound.list project-exports/bound.list
    write_refusals
    clear_claimed
}

write_refusals() {
    mv -f project-exports/.refusals project-exports/refusal.txt
}

# Drops the requests that are settled, with what this run wrote for itself.
clear_claimed() {
    rm -f project-exports/claimed.* project-exports/.wanted project-exports/status project-exports/.restart project-exports/.compose.folders.before
}

main "$@"
