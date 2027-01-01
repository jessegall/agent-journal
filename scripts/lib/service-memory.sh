#!/bin/sh
# Reads each running service's cgroup memory and compares an idle sample with the workload peak.

# Writes one cgroup sample for each service of this Compose project.
read_service_memory() (
    local folder=$1 containers rows tab container service role limit started newline='
'
    shift
    cd "$folder" || return 1
    containers=$(docker compose "$@" ps --quiet) || return 1
    [ -n "$containers" ] || return 1
    # Docker prints one container ID per line.
    # shellcheck disable=SC2086
    rows=$(docker inspect --format "$(service_memory_format)" $containers) || return 1
    tab=$(printf '\t')
    while IFS="$tab" read -r container service role limit started; do
        read_container_memory "$container" "$service" "$role" "$limit" "$newline" "$started"
    done <<EOF
$rows
EOF
)

# Gives the service and its hard memory limit without reading any container environment.
service_memory_format() {
    local tab
    tab=$(printf '\t')
    printf '%s' "{{.Id}}$tab{{index .Config.Labels \"com.docker.compose.service\"}}$tab"
    printf '%s' "{{with index .Config.Labels \"journal.role\"}}{{.}}{{else}}{{.Name}}{{end}}$tab"
    printf '%s' "{{.HostConfig.Memory}}$tab{{.State.StartedAt}}"
}

# Reports the current memory and kernel high-water mark, or marks a failed read as missing.
read_container_memory() {
    local sample current peak
    sample=$(docker exec "$1" cat /sys/fs/cgroup/memory.current /sys/fs/cgroup/memory.peak 2>/dev/null) || sample=
    current=${sample%%"$5"*}
    peak=${sample#*"$5"}
    printf '%s/%s\t%s\t%s\t%s\t%s\t%s\n' "$1" "$6" "$2" "$3" "$4" "${current:--}" "${peak:--}"
}

# Combines the two samples and gives both the measured headroom and the services that exceeded it.
report_service_memory() {
    HOME=/dev/null jq -n -L "$1/installer" --rawfile idle "$2" --rawfile peak "$3" -f "$1/scripts/lib/service-memory.jq"
}

# Keeps the post-update report for Health. An active journal has no idle sample for this update.
check_installed_service_memory() {
    local folder=$1 work=$2 report=$1/storage/installation/reports/service-memory.json
    command -v jq >/dev/null 2>&1 || return 0
    read_service_memory "$folder" > "$work/service-memory-peak.tsv" || return 0
    [ -s "$work/service-memory-peak.tsv" ] || return 0
    write_update_memory_report "$folder" "$work" || return 1
    mkdir -p "$(dirname "$report")" || return 1
    cp "$work/service-memory.json" "$report.new" || return 1
    chmod 644 "$report.new" || return 1
    mv -f "$report.new" "$report" || return 1
    print_update_memory_result "$report"
}

# Keeps the same report in a cluster's installation volume after both app copies have moved to the new release.
check_cluster_service_memory() {
    local work=$1 space=$2
    read_cluster_service_memory "$space" > "$work/service-memory-peak.tsv" || return 0
    [ -s "$work/service-memory-peak.tsv" ] || return 0
    write_update_memory_report . "$work" || return 1
    kubectl -n "$space" exec -i deployment/app -c app -- sh -c '
        umask 022
        cat > "$1.new" && mv -f "$1.new" "$1"
    ' sh /app/storage/installation/reports/service-memory.json < "$work/service-memory.json" || return 1
    print_update_memory_result "$work/service-memory.json"
}

# Reads the current and peak bytes for each ready container of the cluster's journal pods.
read_cluster_service_memory() {
    local pods entries tab id pod container
    pods=$(kubectl -n "$1" get pods --field-selector status.phase=Running -o json) || return 1
    entries=$(printf '%s\n' "$pods" | HOME=/dev/null jq -r '
        .items[]? | .metadata as $pod
        | select($pod.labels["journal-role"] != null)
        | .status.containerStatuses[]?
        | select(.ready and .containerID != null)
        | [.containerID, $pod.name, .name] | @tsv
    ') || return 1
    [ -n "$entries" ] || return 1
    tab=$(printf '\t')
    while IFS="$tab" read -r id pod container; do
        read_cluster_container_memory "$1" "$id" "$pod" "$container"
    done <<EOF
$entries
EOF
}

# Reads the memory and actual cgroup limit without asking for the pod's environment or credentials.
read_cluster_container_memory() {
    local id=$2 pod=$3 container=$4 sample limit
    sample=$(kubectl -n "$1" exec "$pod" -c "$container" -- \
        cat /sys/fs/cgroup/memory.current /sys/fs/cgroup/memory.peak /sys/fs/cgroup/memory.max 2>/dev/null) || return 0
    # The kernel prints one value per line, in bytes.
    # shellcheck disable=SC2086
    set -- $sample
    [ "$#" -eq 3 ] || return 0
    limit=$3
    [ "$limit" != max ] || limit=0
    printf '%s\t%s\t%s\t%s\t%s\t%s\n' "$id" "$container" "$pod" "$limit" "$1" "$2"
}

# Builds the post-update report without waiting for active work to finish.
write_update_memory_report() {
    local idle=$2/service-memory-idle.tsv peak=$2/service-memory-peak.tsv
    if wait_for_idle_journal 0 >/dev/null; then
        cp "$peak" "$idle" || return 1
    else
        : > "$idle"
    fi
    report_service_memory "$1" "$idle" "$peak" > "$2/service-memory.json"
}

# Prints all violations of the installed limits and refuses to mark this update as fully healthy.
print_update_memory_result() {
    print_service_memory_breaches "$1" || return 1
    HOME=/dev/null jq -e '.overLimit == []' "$1" >/dev/null
}

# Names each service over its limit and prints the samples that were measured.
print_service_memory_breaches() {
    local samples tab service role idle peak limit key
    samples=$(HOME=/dev/null jq -r '.overLimit[]
        | [.service, .role, (.idleBytes // "-"), (.peakBytes // "-"), .limitBytes] | @tsv' "$1") || return 1
    [ -n "$samples" ] || return 0
    tab=$(printf '\t')
    while IFS="$tab" read -r service role idle peak limit; do
        case "$idle:$peak" in
            -:*) key=update.service_memory_peak ;;
            *:-) key=update.service_memory_idle ;;
            *) key=update.service_memory_samples ;;
        esac
        print_text "$key" service "$service" role "$role" idle "$idle" peak "$peak" limit "$limit"
    done <<EOF
$samples
EOF
}
