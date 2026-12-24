#!/bin/sh
# Keeps the journal of this folder up to date: runs update.sh when the journal asks for it, and at most once an hour when
# updating automatically is switched on; writes what it knows to the folder the journal reads. Runs as a service; once
# runs a round.
set -eu

. "$(dirname "$0")/lib/update-status.sh"
. "$(dirname "$0")/lib/cluster-journal.sh"
. "$(dirname "$0")/lib/cluster-updates.sh"
. "$(dirname "$0")/lib/github-key.sh"
. "$(dirname "$0")/lib/docker-memory.sh"
. "$(dirname "$0")/../installer/lib/cluster.sh"

main() {
    local folder updates digest
    folder=$(cd "$(dirname "$0")/.." && pwd -P)
    updates=$folder/storage/installation/updates
    mkdir -p "$updates"
    if [ "${1:-${UPDATER_ROUND:-}}" = once ]; then
        run_round "$folder" "$updates"
        return
    fi
    digest=$(cksum < "$folder/scripts/updater.sh")
    while :; do
        run_round "$folder" "$updates"
        restart_when_replaced "$folder" "$digest"
        sleep 10
    done
}

# Starts the updater again from its file when an update replaced it, so the new release's updater runs from then on.
restart_when_replaced() {
    [ "$(cksum < "$1/scripts/updater.sh")" = "$2" ] || exec sh "$1/scripts/updater.sh"
}

# One round: looks for a newer commit when a minute passed or an update was asked for, then runs an uninstall or a factory
# reset when asked, else updates when asked, or when updating automatically is on and a newer commit exists.
run_round() {
    local folder=$1 updates=$2 installed known newest requested=no
    ! runs_in_cluster "$folder" || take_cluster_requests "$folder" "$updates" || return 0
    installed=$(cat "$folder/.installed-commit" 2> /dev/null || printf 'unknown')
    [ ! -f "$updates/request" ] || requested=yes
    known=$(read_status_value "$updates" newest)
    newest=$(newest_commit "$folder" "$updates" "$requested")
    report_status "$folder" "$updates" "$installed" "$newest" no "$(read_status_value "$updates" result)" "$(read_status_value "$updates" step)" \
        "$(read_status_value "$updates" started)" "$(read_status_value "$updates" target)" "$(read_status_value "$updates" finished)"
    [ "$newest" = "$known" ] || notify_update "$folder"
    write_services "$folder" "$updates"
    divide_memory "$folder" "$updates"
    write_docker_alone "$folder" "$updates"
    ! runs_in_cluster "$folder" || share_updates_folder "$folder" "$updates"
    if [ -f "$updates/uninstall" ]; then
        run_uninstall "$folder" "$updates"
    fi
    if [ -f "$updates/factory-reset" ]; then
        rm -f -- "$updates/factory-reset" "$updates/request"
        run_factory_reset "$folder" "$updates"
        return
    fi
    if [ "$requested" = yes ]; then
        rm -f -- "$updates/request"
        run_update "$folder" "$updates" "$installed" "$newest"
    elif is_automatic "$updates" && is_hour_past "$updates" && [ -n "$newest" ] && [ "$newest" != "$installed" ]; then
        run_update "$folder" "$updates" "$installed" "$newest"
    fi
}

# The newest commit of the installed branch, read again when a minute passed or an update was asked for; the one read
# before otherwise, also when GitHub does not answer.
newest_commit() {
    local folder=$1 updates=$2 requested=$3 checked now tip
    checked=$(cat "$updates/checked" 2> /dev/null || printf '0')
    now=$(date +%s)
    if [ "$requested" = no ] && [ $((now - ${checked:-0})) -lt 60 ]; then
        cat "$updates/newest" 2> /dev/null || :
        return
    fi
    tip=$(branch_tip "$folder")
    [ -z "$tip" ] || printf '%s\n' "$tip" > "$updates/newest"
    printf '%s\n' "$now" > "$updates/checked"
    cat "$updates/newest" 2> /dev/null || :
}

# Reads the commit at the tip of the branch the journal was installed from, the way git fetches one: GitHub counts no such
# reads, while its API allows 60 an hour. A repository it refuses is read with the journal's GitHub key.
branch_tip() {
    local repository reference key listing code=0
    repository=$(read_installation_setting "$1" JOURNAL_REPOSITORY "https://github.com/jessegall/agent-journal")
    reference=refs/heads/$(read_installation_setting "$1" JOURNAL_BRANCH "version-6")
    listing=$(request_reference "$repository" "$reference" < /dev/null) || code=$?
    # curl ends with 22 when the server refused.
    if [ "$code" -eq 22 ]; then
        key=$(cd "$1" && read_repository_key "$repository") || return 0
        listing=$(print_curl_login "$key" | request_reference "$repository" "$reference") || return 0
    fi
    printf '%s\n' "$listing" | sed -n "s#^....\\([0-9a-f]\\{40\\}\\) $reference\$#\\1#p"
}

# Requests one reference of a repository the way git does, with the sign-in curl reads from standard input, if any.
request_reference() {
    curl -fsS -K - --max-time 20 -H 'Git-Protocol: version=2' -H 'Content-Type: application/x-git-upload-pack-request' \
        --data-binary "$(print_reference_request "$2")" "$1/git-upload-pack" 2> /dev/null
}

print_reference_request() {
    print_git_line "command=ls-refs"
    printf '0001'
    print_git_line "ref-prefix $1"
    printf '0000'
}

# One line as git sends it: its length in four hexadecimal digits, these and the line end included, then the line.
print_git_line() {
    printf '%04x%s\n' $((${#1} + 5)) "$1"
}

# A value of the installation's settings, or the default when it has none.
read_installation_setting() {
    local value
    value=$(sed -n "s/^$2=//p" "$1/.env" 2> /dev/null | tail -n 1)
    printf '%s\n' "${value:-$3}"
}

is_automatic() {
    [ "$(cat "$1/auto" 2> /dev/null)" = on ]
}

# Whether the last update ended an hour ago, or none ran yet.
is_hour_past() {
    local finished
    finished=$(read_status_value "$1" finished)
    [ $(($(date +%s) - ${finished:-0})) -ge 3600 ]
}

# Writes the status, and gives a journal in a cluster its copy at once.
report_status() {
    local folder=$1
    shift
    write_status "$@"
    ! runs_in_cluster "$folder" || share_updates_folder "$folder" "$1" status
}

# Runs update.sh in the background, with what it prints kept for the Updates page, its step written to the status each
# second while it runs, and its outcome and finish written when it ends.
run_update() {
    local folder=$1 updates=$2 installed=$3 newest=$4 result=updated started target= pid phase step= reported
    # Right after a push the newest commit known is still the installed one: the version shows once update.sh names it.
    [ "$newest" = "$installed" ] || target=$newest
    started=$(date +%s)
    report_status "$folder" "$updates" "$installed" "$newest" yes running "" "$started" "$target"
    notify_update "$folder"
    (cd "$folder" && exec sh ./update.sh) > "$updates/last.log" 2>&1 &
    pid=$!
    while kill -0 "$pid" 2> /dev/null; do
        phase=$(read_phase "$folder")
        reported=$step
        step=$(print_step_of_phase "$phase")
        target=$(tip_of_phase "$phase" "$target")
        report_status "$folder" "$updates" "$installed" "$newest" yes running "$step" "$started" "$target"
        [ "$step" = "$reported" ] || notify_update "$folder"
        sleep 1
    done
    wait "$pid" || result=failed
    # A request made while the update ran asked for this same update.
    rm -f -- "$updates/request"
    [ "$result" = failed ] || step=
    [ "$result" = failed ] || clear_build_cache "$folder" "$updates"
    installed=$(cat "$folder/.installed-commit" 2> /dev/null || printf '%s' "$installed")
    report_status "$folder" "$updates" "$installed" "$newest" no "$result" "$step" "$started" "$target" "$(date +%s)"
    notify_update "$folder"
}

# Removes the journal from the machine, and Docker when the request asks for it; the updater ends with it.
run_uninstall() {
    local removes_docker
    removes_docker=$(cat "$2/uninstall")
    # Docker goes only while it still holds nothing but this journal, as written this round.
    [ "$(cat "$2/docker-alone")" = yes ] || removes_docker=no
    rm -f -- "$2/uninstall" "$2/request" "$2/factory-reset"
    exec sh "$1/scripts/uninstall.sh" "$removes_docker" > /dev/null 2>&1
}

# Writes whether Docker holds nothing but this journal and can be removed without a password, so the uninstall offers to
# remove it too.
write_docker_alone() {
    local project alone=no
    project=$(read_installation_setting "$1" COMPOSE_PROJECT_NAME "")
    # Docker here only builds the images of a journal in a cluster, so it says nothing of what the journal uses.
    if ! runs_in_cluster "$1" && (cd "$1" && . ./scripts/lib/docker-removal.sh && can_remove_docker && hold_only_journal "$project" 2> /dev/null); then
        alone=yes
    fi
    printf '%s\n' "$alone" > "$2/docker-alone"
}

# Puts the journal back to a bare new installation, with what it prints kept beside the update's log.
run_factory_reset() {
    (cd "$1" && exec sh ./scripts/factory-reset.sh) > "$2/reset.log" 2>&1 || :
}

# Notifies the journal that its update started, moved on a step or ended, so every open page shows it; a journal that
# does not answer reads the status when its pages are next loaded.
notify_update() {
    (cd "$1" && run_in_app php artisan journal:update-reported) > /dev/null 2>&1 || :
}

# After an update, clears what the build left when the journal's setting says so; the next update then builds anew.
clear_build_cache() {
    [ "$(cat "$2/build-cache" 2> /dev/null)" = clear ] || return 0
    clear_image_cache "$1" "$(sed -n 's/^JOURNAL_CLUSTER=//p' "$1/.env" 2> /dev/null)"
}

# The phase update.sh marked last, such as "build <commit>"; nothing before it marks one.
read_phase() {
    cat "$1/.update/lock/phase" 2> /dev/null || :
}

# The step the journal shows for a phase: build, install or restart; nothing for the phases before the build.
print_step_of_phase() {
    case $1 in
        swap* | build*) printf 'build\n' ;;
        backup* | migrate*) printf 'install\n' ;;
        start*) printf 'restart\n' ;;
    esac
}

# The commit a phase names, or the commit given when the phase names none.
tip_of_phase() {
    case $1 in
        *' '*) printf '%s\n' "${1##* }" ;;
        *) printf '%s\n' "$2" ;;
    esac
}

# Writes the state of each container of the installation, one tab-separated line each, and the last lines of its log,
# for the Services page; leaves what it wrote before when Docker does not answer.
write_services() {
    local folder=$1 updates=$2 containers
    if runs_in_cluster "$folder"; then
        write_cluster_services "$folder" "$updates"
        return 0
    fi
    containers=$(cd "$folder" && docker compose ps --all --quiet 2> /dev/null) || return 0
    [ -n "$containers" ] || return 0
    # The container ids are words of their digest.
    # shellcheck disable=SC2086
    docker inspect --format "$(print_container_format)" $containers > "$updates/services.new" 2> /dev/null || return 0
    mv -f "$updates/services.new" "$updates/services"
    write_usage "$updates" "$containers"
    write_second_journals "$folder" "$updates"
    write_logs "$updates"
    date +%s > "$updates/reported"
}

# The container's name, service, number, state, health, start and restarts, as docker inspect writes them.
print_container_format() {
    local tab
    tab=$(printf '\t')
    printf '%s' "{{.Name}}${tab}{{index .Config.Labels \"com.docker.compose.service\"}}${tab}"
    printf '%s' "{{index .Config.Labels \"com.docker.compose.container-number\"}}${tab}{{.State.Status}}${tab}"
    printf '%s' "{{if .State.Health}}{{.State.Health.Status}}{{end}}${tab}{{.State.StartedAt}}${tab}{{.RestartCount}}"
}

# What each container uses now, one tab-separated line each: its name, its CPU and its memory; the last report stays
# when Docker does not answer.
write_usage() {
    # The container ids are words of their digest.
    # shellcheck disable=SC2086
    docker stats --no-stream --format "{{.Name}}	{{.CPUPerc}}	{{.MemUsage}}" $2 > "$1/usage.new" 2> /dev/null || return 0
    mv -f "$1/usage.new" "$1/usage"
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

main "$@"
