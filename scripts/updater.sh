#!/bin/sh
# Keeps the journal of this folder up to date: runs update.sh when the journal asks for it, and at most once an hour when
# updating automatically is switched on, a commit that failed once a day; writes what it knows to the folder the journal
# reads. Runs as a service; once runs a round.
set -eu

. "$(dirname "$0")/lib/update-status.sh"
. "$(dirname "$0")/lib/settings.sh"
. "$(dirname "$0")/lib/lock.sh"
. "$(dirname "$0")/lib/cluster-journal.sh"
. "$(dirname "$0")/lib/cluster-updates.sh"
. "$(dirname "$0")/lib/github-key.sh"
. "$(dirname "$0")/lib/docker-memory.sh"
. "$(dirname "$0")/lib/docker-start.sh"
. "$(dirname "$0")/lib/docker-priority.sh"
. "$(dirname "$0")/lib/service-report.sh"
. "$(dirname "$0")/lib/found-sign-ins.sh"
. "$(dirname "$0")/lib/ports.sh"
. "$(dirname "$0")/lib/machine-network.sh"
. "$(dirname "$0")/lib/network-address.sh"
. "$(dirname "$0")/lib/script-digest.sh"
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
    digest=$(print_script_digest "$folder/scripts")
    while :; do
        run_round "$folder" "$updates"
        restart_when_replaced "$folder" "$digest"
        sleep 10
    done
}

# Starts the updater again when an update replaced a script it uses, so the new release's updater runs from then on.
restart_when_replaced() {
    [ "$(print_script_digest "$1/scripts")" = "$2" ] || exec sh "$1/scripts/updater.sh"
}

# One round: looks for a newer commit when a minute passed or an update was asked for, then runs an uninstall or a factory
# reset when asked and no update holds the lock, else updates when asked, or when updating automatically is on and a
# newer commit exists that did not just fail.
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
    report_docker_priority "$updates"
    write_docker_alone "$folder" "$updates"
    write_sign_ins "$folder" "$updates"
    if runs_in_cluster "$folder"; then
        share_updates_folder "$folder" "$updates"
    else
        update_machine_network "$folder" "$updates" || :
        update_network_address "$folder" "$updates" || :
    fi
    ! is_removal_held_back "$folder" "$updates" || return 0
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
    elif is_automatic "$updates" && is_time_past "$updates" 3600 && [ -n "$newest" ] && [ "$newest" != "$installed" ] &&
        ! has_just_failed "$updates" "$newest"; then
        run_update "$folder" "$updates" "$installed" "$newest"
    fi
}

# Whether an uninstall or a factory reset is asked while an update, such as ./update.sh by hand, holds the lock; the
# request stays for a later round.
is_removal_held_back() {
    { [ -f "$2/uninstall" ] || [ -f "$2/factory-reset" ]; } && lock_is_held "$1/.update/lock"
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

is_automatic() {
    [ "$(cat "$1/auto" 2> /dev/null)" = on ]
}

# Whether the last update ended the given seconds ago or longer, or none ran yet.
is_time_past() {
    local finished
    finished=$(read_status_value "$1" finished)
    [ $(($(date +%s) - ${finished:-0})) -ge "$2" ]
}

# Whether an update to the commit failed less than a day ago.
has_just_failed() {
    [ "$(read_status_value "$1" result)" = failed ] && [ "$(read_status_value "$1" target)" = "$2" ] &&
        ! is_time_past "$1" 86400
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

# Writes which sign-ins this machine has, and notifies the journal when they changed. The machine of a
# cluster is of no user, so it does not look there.
write_sign_ins() {
    ! runs_in_cluster "$1" || return 0
    ! write_found_sign_ins "$1" "$2" || notify_update "$1"
}

# After an update, clears what the build left when the journal's setting says so; the next update then builds anew.
clear_build_cache() {
    [ "$(cat "$2/build-cache" 2> /dev/null)" = clear ] || return 0
    clear_image_cache "$1" "$(read_setting JOURNAL_CLUSTER "$1")"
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

# Writes what the services of the journal do, for its Services page and its health.
write_services() {
    if runs_in_cluster "$1"; then
        write_cluster_services "$1" "$2"
    else
        write_service_report "$1" "$2"
    fi
}

main "$@"
