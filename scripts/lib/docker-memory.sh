#!/bin/sh
# Divides the memory of this machine as a user chose it on the Resources page: the limit of the agents' own Docker, and
# the memory of Docker itself where its app takes a new amount. Runs on the machine, outside Docker.
#   . scripts/lib/docker-memory.sh

# How long the journal may take to answer after Docker restarted.
JOURNAL_WAIT_SECONDS=${JOURNAL_WAIT_SECONDS:-300}

# How long agents may take to finish their turns before Docker restarts, a little more than the longest turn.
AGENTS_WAIT_SECONDS=1890

# One round: divide_memory <folder of the journal> <reports folder>
divide_memory() {
    ! is_cluster_folder "$1" || return 0
    report_docker_app "$2"
    limit_agents "$1" "$2"
    resize_docker "$1" "$2"
}

is_cluster_folder() {
    command -v runs_in_cluster > /dev/null 2>&1 && runs_in_cluster "$1"
}

# Gives the agents' own Docker the most memory the journal chose for agents and their commands, when that changed; what
# they use now stays below it, else a later round tries again.
limit_agents() {
    local folder=$1 bytes container used
    bytes=$(read_taken "$folder" agent-memory) || return 0
    container=$(cd "$folder" && docker compose ps --quiet agent-docker 2> /dev/null) || return 0
    [ -n "$container" ] || return 0
    [ "$(docker inspect --format '{{.HostConfig.Memory}}' "$container" 2> /dev/null)" != "$bytes" ] || return 0
    used=$(docker exec "$container" sed -n 's/^anon //p' /sys/fs/cgroup/memory.stat 2> /dev/null) || used=0
    [ "${used:-0}" -lt "$bytes" ] || return 0
    docker update --memory "$bytes" --memory-swap "$bytes" "$container" > /dev/null 2>&1 || :
}

# Writes whether Docker's memory can be changed from here, and which projects stop with it; the journal reads both.
report_docker_app() {
    if ! can_resize_docker; then
        rm -f -- "$1/docker-app" "$1/docker-projects"
        return 0
    fi
    printf 'orbstack\n' > "$1/docker-app"
    docker ps --format '{{.Label "com.docker.compose.project"}}' 2> /dev/null | sort -u | print_filled_lines \
        > "$1/docker-projects.new" || return 0
    mv -f "$1/docker-projects.new" "$1/docker-projects"
}

# The lines of standard input that hold something.
print_filled_lines() {
    local line
    while IFS= read -r line; do
        [ -z "$line" ] || printf '%s\n' "$line"
    done
}

can_resize_docker() {
    command -v orbctl > /dev/null 2>&1 && [ "$(read_docker_memory)" -gt 0 ] 2> /dev/null
}

# The megabytes Docker has now, as its app keeps them.
read_docker_memory() {
    local name value
    orbctl config show 2> /dev/null | while read -r name value; do
        [ "$name" != memory_mib: ] || printf '%s\n' "$value"
    done
}

# Gives Docker the memory the journal asked for, or restarts it as asked: agents finish first, then Docker restarts and starts everything that
# ran. When the journal does not answer after that, Docker gets its old memory back.
resize_docker() {
    local folder=$1 updates=$2 wanted old started containers result=applied restart=
    ! read_taken "$folder" docker-restart > /dev/null || restart=yes
    wanted=$(read_taken "$folder" docker-memory) || wanted=
    drop_taken "$folder" "$updates" docker-memory docker-memory-cancel docker-restart
    [ -n "$wanted$restart" ] || return 0
    can_resize_docker || return 0
    old=$(read_docker_memory)
    # A restart that was asked for keeps the memory Docker has, unless another amount was asked for with it.
    wanted=${wanted:-$old}
    [ "$old" != "$wanted" ] || [ -n "$restart" ] || return 0
    started=$(date +%s)
    containers=$(docker ps --quiet)
    : > "$updates/docker-resize.log"
    if ! finish_agents "$folder" "$updates" "$old" "$wanted" "$started"; then
        drop_taken "$folder" "$updates" docker-memory-cancel
        rm -f -- "$updates/docker-resize"
        return 0
    fi
    if ! restart_docker "$folder" "$updates" "$wanted" "$old" "$wanted" "$started" "$containers"; then
        result=failed
        restart_docker "$folder" "$updates" "$old" "$old" "$wanted" "$started" "$containers" || :
    fi
    write_resize "$updates" "$result" "" "$old" "$wanted" "$started" "$(date +%s)"
}

# Stops the service that starts turns, which begins no new one and ends once every turn is done. A cancel starts it
# again.
finish_agents() {
    local folder=$1 updates=$2 pid
    (cd "$folder" && exec docker compose stop --timeout "$AGENTS_WAIT_SECONDS" turns) \
        >> "$updates/docker-resize.log" 2>&1 &
    pid=$!
    while kill -0 "$pid" 2> /dev/null; do
        # No rounds run while agents finish, so what closes a network address is taken here as well.
        follow_network_switches "$folder" "$updates"
        take_requests "$folder" "$updates" docker-memory-cancel
        if read_taken "$folder" docker-memory-cancel > /dev/null; then
            kill "$pid" 2> /dev/null || :
            wait "$pid" 2> /dev/null || :
            (cd "$folder" && docker compose start turns) >> "$updates/docker-resize.log" 2>&1 || :
            return 1
        fi
        write_resize "$updates" running agents "$3" "$4" "$5"
        sleep 1
    done
    wait "$pid" || :
}

# Sets the memory and restarts Docker with every container that ran:
#   restart_docker <folder> <updates> <megabytes> <old> <wanted> <started> <containers>
restart_docker() {
    local folder=$1 updates=$2 pid
    write_resize "$updates" running docker "$4" "$5" "$6"
    {
        printf 'Docker gets %s MB\n' "$3"
        orbctl config set memory_mib "$3" && orbctl stop && start_orbstack "$(command -v orbctl)"
    } >> "$updates/docker-resize.log" 2>&1 || return 1
    write_resize "$updates" running journal "$4" "$5" "$6"
    wait_for docker info || return 1
    # The container ids are words of their digest.
    # shellcheck disable=SC2086
    docker start $7 >> "$updates/docker-resize.log" 2>&1 || :
    wait_for is_journal_up "$folder"
}

is_journal_up() {
    local web
    web=$(cd "$1" && docker compose ps --quiet web 2> /dev/null) && [ -n "$web" ] \
        && [ "$(docker inspect --format '{{.State.Health.Status}}' "$web" 2> /dev/null)" = healthy ]
}

# Tries a command each second until it succeeds: wait_for <command> [argument ...]
wait_for() {
    local left=$JOURNAL_WAIT_SECONDS
    until "$@" > /dev/null 2>&1; do
        left=$((left - 1))
        [ "$left" -gt 0 ] || return 1
        sleep 1
    done
}

# The state the journal reads, one name=value line each, written whole:
#   write_resize <updates> <state> <step> <old> <wanted> <started> [finished]
write_resize() {
    {
        printf 'state=%s\nfrom=%s\nto=%s\nstarted=%s\n' "$2" "$4" "$5" "$6"
        [ -z "$3" ] || printf 'step=%s\n' "$3"
        [ -z "${7:-}" ] || printf 'finished=%s\n' "$7"
        printf 'beat=%s\n' "$(date +%s)"
    } > "$1/docker-resize.new"
    mv -f "$1/docker-resize.new" "$1/docker-resize"
}
