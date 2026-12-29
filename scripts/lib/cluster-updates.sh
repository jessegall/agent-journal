#!/bin/sh
# Sourced by the updater: carries what a journal in a cluster asks and what the updater reports between the two, as they
# share no folder there, and reports what runs in the cluster.

# The files in which the journal asks for something, which are gone once the updater took them.
CLUSTER_REQUESTS="request uninstall factory-reset"

# Takes what the journal asks and its switches as the updater keeps them; fails when the journal cannot be reached:
# take_cluster_requests <folder> <reports folder>
take_cluster_requests() {
    local folder=$1 reports=$2 name listed=$1/.update/asked
    connect_to_cluster "$folder" "$folder/.update" || return 1
    run_in_installation_folder "$folder" "$(print_request_listing)" \
        $CLUSTER_REQUESTS auto build-cache > "$listed" < /dev/null 2> /dev/null || return 1
    for name in $CLUSTER_REQUESTS auto build-cache; do
        grep -q "^$name=" "$listed" || continue
        sed -n "s/^$name=//p" "$listed" > "$folder/.update/requests/$name.listed"
        keep_request "$folder" "$reports" "$name" "$folder/.update/requests/$name.listed"
        rm -f -- "$folder/.update/requests/$name.listed"
    done
}

# Code for the app: prints each request as name=line, all of its lines as one, so a request of more than one line fits no
# form.
print_request_listing() {
    cat << 'CODE'
print_requests() {
    local name
    for name in "$@"; do
        [ ! -f "$name" ] || [ -L "$name" ] || printf '%s=%s\n' "$name" "$(printf '%s' "$(head -c 200 "$name")" | tr '\n' ' ')"
    done
}
cd requests && print_requests "$@"
CODE
}

# Gives the journal the reports named, or all the updater writes, and takes away the requests that were taken and are done.
# A journal that restarts gets them the next time.
share_reports() {
    local folder=$1 reports=$2 name files= done= listed=$1/.update/asked
    shift 2
    [ $# -gt 0 ] || set -- status last.log reset.log docker-alone services usage logs reported stopped-services
    for name in "$@"; do
        [ ! -e "$reports/$name" ] || files="$files $name"
    done
    for name in $CLUSTER_REQUESTS; do
        [ -f "$folder/.update/requests/$name" ] || ! grep -q "^$name=" "$listed" 2> /dev/null || done="$done $name"
    done
    # The names are words of the updater's own files.
    # shellcheck disable=SC2086
    tar -C "$reports" -cf - $files | run_in_installation_folder "$folder" \
        'tar -C reports -xof - && for name in "$@"; do rm -f -- "requests/$name"; done' $done > /dev/null 2>&1 || return 0
    for name in $done; do
        sed "/^$name=/d" "$listed" > "$listed.new" && mv -f "$listed.new" "$listed"
    done
}

# Runs shell code in the installation folder of the journal's app: run_in_installation_folder <folder> <code> [arguments...]
run_in_installation_folder() {
    local folder=$1 code=$2
    shift 2
    (cd "$folder" && run_limited "$APP_ANSWER_SECONDS" run_in_app sh -c "cd /app/storage/installation && $code" installation "$@")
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
    watch_stopped_services "$1" "$updates" report
}

# A container's name, service, number, state, health, start, restarts and last end, as the updater writes them for Compose.
print_pod_format() {
    local container
    container='{{$pod}}.{{.name}}{{"\t"}}{{.name}}{{"\t"}}1{{"\t"}}{{if .state.running}}running{{"\t"}}{{if .ready}}healthy{{else}}unhealthy{{end}}{{"\t"}}{{.state.running.startedAt}}{{else}}exited{{"\t\t"}}{{end}}{{"\t"}}{{.restartCount}}{{"\t"}}{{if .lastState.terminated}}{{.lastState.terminated.exitCode}}{{"\t"}}{{if eq .lastState.terminated.reason "OOMKilled"}}memory{{else}}-{{end}}{{"\t"}}failed{{else}}0{{"\t"}}-{{"\t"}}-{{end}}{{"\n"}}'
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
