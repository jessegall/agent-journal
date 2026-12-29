# What each container of a journal does, for its Services page and its health. A script on the machine reads it, as only
# that reaches Docker:
#   . scripts/lib/service-report.sh, after lock.sh and stopped-services.sh

# Writes the state of each container of the installation, one tab-separated line each, and the last lines of its log,
# for the Services page; leaves what it wrote before when Docker does not answer.
write_service_report() {
    local folder=$1 updates=$2 containers
    containers=$(cd "$folder" && docker compose ps --all --quiet 2> /dev/null) || return 0
    [ -n "$containers" ] || return 0
    # The container ids are words of their digest.
    # shellcheck disable=SC2086
    docker inspect --format "$(print_container_format)" $containers > "$updates/services.new" 2> /dev/null || return 0
    mv -f "$updates/services.new" "$updates/services"
    write_usage "$updates"
    write_origins "$updates"
    write_second_journals "$folder" "$updates"
    write_logs "$updates"
    date +%s > "$updates/reported"
    watch_stopped_services "$folder" "$updates" start
}

# The container's name, service, number, state, health, start and restarts, as docker inspect writes them, then its exit
# code, whether it ran out of memory and whether its last start failed, a dash for no.
print_container_format() {
    local tab
    tab=$(printf '\t')
    printf '%s' "{{.Name}}${tab}{{index .Config.Labels \"com.docker.compose.service\"}}${tab}"
    printf '%s' "{{index .Config.Labels \"com.docker.compose.container-number\"}}${tab}{{.State.Status}}${tab}"
    printf '%s' "{{if .State.Health}}{{.State.Health.Status}}{{end}}${tab}{{.State.StartedAt}}${tab}{{.RestartCount}}${tab}"
    printf '%s' "{{.State.ExitCode}}${tab}{{if .State.OOMKilled}}memory{{else}}-{{end}}${tab}"
    printf '%s' "{{if .State.Error}}failed{{else}}-{{end}}"
}

# What each container on the machine uses now, one tab-separated line each: its name, its CPU and its memory. Those of the
# journal go in a file of their own; the last report stays when Docker does not answer.
write_usage() {
    local updates=$1 line report
    docker stats --no-stream --format "{{.Name}}	{{.CPUPerc}}	{{.MemUsage}}" > "$updates/stats.new" 2> /dev/null || return 0
    : > "$updates/usage.new"
    : > "$updates/outside-usage.new"
    while IFS= read -r line; do
        report=outside-usage
        ! grep -qF "/${line%%	*}	" "$updates/services" || report=usage
        printf '%s\n' "$line" >> "$updates/$report.new"
    done < "$updates/stats.new"
    mv -f "$updates/usage.new" "$updates/usage"
    mv -f "$updates/outside-usage.new" "$updates/outside-usage"
    rm -f -- "$updates/stats.new"
}

# Where each running container comes from, one tab-separated line each: its name, the folder its Compose project was
# started from and what it mounts. The last report stays when Docker does not answer.
write_origins() {
    local updates=$1
    docker ps --no-trunc --format "$(print_origin_format)" > "$updates/origins.new" 2> /dev/null || return 0
    mv -f "$updates/origins.new" "$updates/origins"
}

# The container's name, the folder of its Compose project and its mounts, as docker ps writes them.
print_origin_format() {
    local tab
    tab=$(printf '\t')
    printf '%s' "{{.Names}}${tab}{{.Label \"com.docker.compose.project.working_dir\"}}${tab}{{.Mounts}}"
}

# Every other complete journal that runs on this machine, one tab-separated line each: its name in Docker, its folder and
# how long it runs. A journal is complete once its web app runs.
write_second_journals() {
    local folder=$1 updates=$2 own tab
    own=$(read_installation_setting "$folder" COMPOSE_PROJECT_NAME "$(basename "$folder")")
    tab=$(printf '\t')
    docker ps --filter "label=journal.role=Web app" --format "$(print_journal_format)" > "$updates/second-journals.new" 2> /dev/null \
        || return 0
    grep -v "^$own$tab" "$updates/second-journals.new" > "$updates/second-journals" || :
    rm -f -- "$updates/second-journals.new"
}

# The name of the journal, its folder and how long it runs, as docker ps writes them.
print_journal_format() {
    local tab
    tab=$(printf '\t')
    printf '%s' "{{.Label \"com.docker.compose.project\"}}${tab}{{.Label \"com.docker.compose.project.working_dir\"}}${tab}"
    printf '%s' "{{.RunningFor}}"
}

# The last thousand lines of each container's log, one file each, named after the container.
write_logs() {
    local updates=$1 name
    mkdir -p "$updates/logs"
    for name in $(cut -f1 "$updates/services" | sed 's#^/##'); do
        docker logs --timestamps --tail 1000 "$name" > "$updates/logs/$name.new" 2>&1 || :
        mv -f "$updates/logs/$name.new" "$updates/logs/$name"
    done
}

# A value of the installation's settings, or the default when it has none.
read_installation_setting() {
    local value
    value=$(sed -n "s/^$2=//p" "$1/.env" 2> /dev/null | tail -n 1)
    printf '%s\n' "${value:-$3}"
}
