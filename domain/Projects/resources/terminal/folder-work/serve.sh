#!/bin/sh
# Keeps one work script running for each folder the user lets agents work in, and ends the one of a folder that left the
# list. The service of this machine starts it at login.
set -u

main() {
    local scripts workers STARTS_PID
    STARTS_PID=''
    scripts=$(cd "$(dirname "$0")" && pwd -P)
    # shellcheck disable=SC1091
    . "$scripts/../lib/agent-folders.sh"
    umask 077
    workers=$(print_agents_home)/workers
    mkdir -p "$workers" || exit 1
    local JOURNAL_STARTS_REQUEST="$workers/starts-requested" login_path="$workers/login-path"
    export JOURNAL_STARTS_REQUEST
    rm -f -- "$JOURNAL_STARTS_REQUEST" "$login_path" || exit 1
    # What an earlier service noted says nothing about the programs that run now.
    forget_workers "$workers"
    # shellcheck disable=SC2064
    trap "end_workers '$workers' ' '" EXIT
    trap 'exit 143' TERM INT
    while :; do
        end_workers "$workers" "$(print_worker_names)"
        start_missing_workers "$scripts" "$workers"
        take_requested_starts "$scripts/../client/take-starts.sh" "$login_path"
        sleep 2
    done
}

# Runs at most one start lookup for all the workers of this service.
take_requested_starts() {
    local script=$1 JOURNAL_LOGIN_PATH_FILE=$2 JOURNAL_STARTS_FOLDERS
    [ -f "$JOURNAL_STARTS_REQUEST" ] && [ -f "$script" ] || return 0
    if [ -n "$STARTS_PID" ]; then
        kill -0 "$STARTS_PID" 2> /dev/null && return 0
        wait "$STARTS_PID" 2> /dev/null || :
    fi
    rm -f -- "$JOURNAL_STARTS_REQUEST" || return 0
    JOURNAL_STARTS_FOLDERS=$(list_agent_folders | cut -f 1)
    export JOURNAL_LOGIN_PATH_FILE JOURNAL_STARTS_FOLDERS
    sh "$script" < /dev/null > /dev/null 2>&1 &
    STARTS_PID=$!
}

# Each line of the list has a file named by its digest, which holds the number of its work script; it is empty when
# none runs. A work script that ended well was refused its key, so its folder leaves the list.
start_missing_workers() {
    local scripts=$1 workers=$2 folder origin image key tab file
    tab=$(printf '\t')
    list_agent_folders > "$workers/list"
    while IFS=$tab read -r folder origin image key; do
        file="$workers/$(print_worker_name "$folder$origin$image$key").pid"
        is_worker_running "$file" && continue
        if [ -s "$file" ] && wait "$(cat "$file")"; then
            forget_agent_folder "$folder" "$origin"
            : > "$file"
            continue
        fi
        printf '%s\n' "$key" | sh "$scripts/work.sh" "$folder" "$origin" "$image" > /dev/null 2>&1 &
        printf '%s\n' "$!" > "$file"
    done < "$workers/list"
}

# Ends each work script whose name is not among the names.
end_workers() {
    local file
    for file in "$1"/*.pid; do
        [ -s "$file" ] || continue
        case "$2" in *" $(basename "$file" .pid) "*) continue ;; esac
        kill "$(cat "$file")" 2> /dev/null
        : > "$file"
    done
}

forget_workers() {
    local file
    for file in "$1"/*.pid; do
        [ ! -f "$file" ] || : > "$file"
    done
}

print_worker_names() {
    local folder origin image key tab
    tab=$(printf '\t')
    printf ' '
    list_agent_folders | while IFS=$tab read -r folder origin image key; do
        printf '%s ' "$(print_worker_name "$folder$origin$image$key")"
    done
}

is_worker_running() {
    [ -s "$1" ] && kill -0 "$(cat "$1")" 2> /dev/null
}

print_worker_name() {
    printf '%s' "$1" | cksum | tr ' ' '-'
}

main "$@"
