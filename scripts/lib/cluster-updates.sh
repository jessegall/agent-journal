#!/bin/sh
# Sourced by the updater: keeps its updates folder and the one of a journal in a cluster the same, as the two share no
# folder there, and reports what runs in the cluster.

# The files in which the journal asks for something, which are gone once the updater took them.
CLUSTER_REQUESTS="request uninstall factory-reset"

# Reads what the journal asks and its switches into the updater's folder; fails when the journal cannot be reached.
take_cluster_requests() {
    local folder=$1 updates=$2 name
    mkdir -p "$folder/.update"
    connect_to_cluster "$folder" "$folder/.update" || return 1
    run_in_updates_folder "$folder" 'for name in "$@"; do [ ! -f "$name" ] || printf "%s=%s\n" "$name" "$(cat "$name")"; done' \
        $CLUSTER_REQUESTS auto build-cache > "$updates/asked" < /dev/null 2> /dev/null || return 1
    for name in $CLUSTER_REQUESTS auto build-cache; do
        ! grep -q "^$name=" "$updates/asked" || sed -n "s/^$name=//p" "$updates/asked" > "$updates/$name"
    done
}

# Gives the journal the files named, or all the updater writes, and takes away the requests that were taken and are done.
# A journal that restarts gets them the next time.
share_updates_folder() {
    local folder=$1 updates=$2 name files= done=
    shift 2
    [ $# -gt 0 ] || set -- status newest last.log reset.log docker-alone services usage logs reported
    for name in "$@"; do
        [ ! -e "$updates/$name" ] || files="$files $name"
    done
    for name in $CLUSTER_REQUESTS; do
        [ -f "$updates/$name" ] || ! grep -q "^$name=" "$updates/asked" 2> /dev/null || done="$done $name"
    done
    # The names are words of the updater's own files.
    # shellcheck disable=SC2086
    tar -C "$updates" -cf - $files | run_in_updates_folder "$folder" 'tar -xof - && rm -f -- "$@"' $done > /dev/null 2>&1 || return 0
    for name in $done; do
        sed "/^$name=/d" "$updates/asked" > "$updates/asked.new" && mv -f "$updates/asked.new" "$updates/asked"
    done
}

# Runs shell code in the updates folder of the journal's app: run_in_updates_folder <folder> <code> [arguments...]
run_in_updates_folder() {
    local folder=$1 code=$2
    shift 2
    (cd "$folder" && run_in_app sh -c "cd /app/storage/installation/updates && $code" updates "$@")
}

# Writes the state, the use and the last lines of the log of every container of the journal's pods, in the lines the
# Services page reads, once a minute; leaves what it wrote before when the cluster does not answer.
write_cluster_services() {
    local updates=$2 namespace reported pod container cpu memory rest
    reported=$(cat "$updates/reported" 2> /dev/null || printf '0')
    [ $(($(date +%s) - ${reported:-0})) -ge 60 ] || return 0
    namespace=$(print_journal_namespace "$1")
    kubectl --request-timeout=15s -n "$namespace" get pods --field-selector=status.phase!=Succeeded \
        -o go-template="$(print_pod_format)" > "$updates/services.new" 2> /dev/null || return 0
    mv -f "$updates/services.new" "$updates/services"
    kubectl --request-timeout=15s -n "$namespace" top pods --containers --no-headers 2> /dev/null |
        while read -r pod container cpu memory rest; do
            cpu=${cpu%m}
            case $memory in *Mi) memory=${memory}B ;; esac
            printf '%s.%s\t%d.%02d%%\t%s\n' "$pod" "$container" "$((cpu / 10))" "$(((cpu % 10) * 10))" "$memory"
        done > "$updates/usage"
    write_cluster_logs "$updates" "$namespace"
    date +%s > "$updates/reported"
}

# A container's name, service, number, state, health, start and restarts, as the updater writes them for Compose.
print_pod_format() {
    local container
    container='{{$pod}}.{{.name}}{{"\t"}}{{.name}}{{"\t"}}1{{"\t"}}{{if .state.running}}running{{"\t"}}{{if .ready}}healthy{{else}}unhealthy{{end}}{{"\t"}}{{.state.running.startedAt}}{{else}}exited{{"\t\t"}}{{end}}{{"\t"}}{{.restartCount}}{{"\n"}}'
    printf '%s' "{{range .items}}{{\$pod := .metadata.name}}{{range .status.initContainerStatuses}}{{if not .state.terminated}}$container{{end}}{{end}}"
    printf '%s' "{{range .status.containerStatuses}}$container{{end}}{{end}}"
}

write_cluster_logs() {
    local updates=$1 name
    mkdir -p "$updates/logs"
    for name in $(cut -f1 "$updates/services"); do
        kubectl --request-timeout=15s -n "$2" logs --timestamps --tail=1000 "${name%%.*}" -c "${name#*.}" > "$updates/logs/$name.new" 2>&1 || :
        mv -f "$updates/logs/$name.new" "$updates/logs/$name"
    done
}
