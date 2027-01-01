#!/bin/sh
# Keeps the journal of this folder up to date: runs update.sh when the journal asks for it, and at most once an hour when
# updating automatically is switched on, a commit that failed once a day; writes what it knows to the folder the journal
# reads. Runs as a service; once runs a round.
set -eu

. "$(dirname "$0")/lib/update-status.sh"
. "$(dirname "$0")/lib/update-requests.sh"
. "$(dirname "$0")/lib/settings.sh"
. "$(dirname "$0")/lib/lock.sh"
. "$(dirname "$0")/lib/cluster-journal.sh"
. "$(dirname "$0")/lib/journal-records.sh"
. "$(dirname "$0")/lib/cluster-updates.sh"
. "$(dirname "$0")/lib/github-key.sh"
. "$(dirname "$0")/lib/docker-memory.sh"
. "$(dirname "$0")/lib/docker-start.sh"
. "$(dirname "$0")/lib/docker-priority.sh"
. "$(dirname "$0")/lib/stopped-services.sh"
. "$(dirname "$0")/lib/service-report.sh"
. "$(dirname "$0")/lib/found-sign-ins.sh"
. "$(dirname "$0")/lib/ports.sh"
. "$(dirname "$0")/lib/docker-doors.sh"
. "$(dirname "$0")/lib/machine-network.sh"
. "$(dirname "$0")/lib/network-address.sh"
. "$(dirname "$0")/lib/rolling-release.sh"
. "$(dirname "$0")/lib/connected-services.sh"
. "$(dirname "$0")/lib/jq.sh"
. "$(dirname "$0")/lib/script-digest.sh"
. "$(dirname "$0")/../resources/terminal/lib/texts.sh"
. "$(dirname "$0")/../installer/lib/cluster.sh"

# Every request the updater takes, a cancel before what it cancels.
ALL_REQUESTS="request factory-reset uninstall auto build-cache network-switch machine-network docker-memory-cancel
docker-memory docker-restart agent-memory extension-request extension-stop"

# How many rounds of a running update pass before the open pages read it again, which shows them that it still works.
NOTICE_ROUNDS=${UPDATER_NOTICE_ROUNDS:-15}

# How many rounds of one second pass before a running update is reported anew though it marked nothing new, which keeps
# its heartbeat, and before the switches and the log are looked at though nothing was written.
REFRESH_ROUNDS=10

main() {
    local folder reports digest
    LOG_SENT=0
    JOURNAL_EXTENSION_CHANGE=${JOURNAL_EXTENSION_CHANGE-}
    folder=$(cd "$(dirname "$0")/.." && pwd -P)
    reports=$folder/storage/installation/reports
    mkdir -p "$reports"
    # A start of the journal tries the Docker of agents anew, also when the watch had given up on it.
    rm -f -- "$folder/.update/services/agent-docker"
    if [ "${1:-${UPDATER_ROUND:-}}" = once ]; then
        run_round "$folder" "$reports"
        return
    fi
    digest=$(print_script_digest "$folder/scripts")
    while :; do
        run_round "$folder" "$reports"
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
    local folder=$1 reports=$2 installed known newest requested=no
    prepare_updater_folders "$folder" || return 0
    if runs_in_cluster "$folder"; then
        take_cluster_requests "$folder" "$reports" || return 0
    else
        take_requests "$folder" "$reports" $ALL_REQUESTS
    fi
    installed=$(cat "$folder/.installed-commit" 2> /dev/null || printf 'unknown')
    ! read_taken "$folder" request > /dev/null || requested=yes
    known=$(read_status_value "$reports" newest)
    newest=$(newest_commit "$folder" "$requested")
    report_status "$folder" "$reports" "$installed" "$newest" no "$(read_status_value "$reports" result)" "$(read_status_value "$reports" step)" \
        "$(read_status_value "$reports" started)" "$(read_status_value "$reports" target)" "$(read_status_value "$reports" finished)" \
        "$(print_change_lines "$reports")"
    [ "$newest" = "$known" ] || notify_update "$folder"
    write_services "$folder" "$reports"
    connect_started_services "$folder" "$reports"
    divide_memory "$folder" "$reports"
    report_docker_priority "$reports"
    write_docker_alone "$folder" "$reports"
    write_sign_ins "$folder" "$reports"
    runs_in_cluster "$folder" || (cd "$folder" && remove_drained_turns "$reports/retired-turns") || :
    if runs_in_cluster "$folder"; then
        share_reports "$folder" "$reports"
    else
        update_machine_network "$folder" "$reports" || :
        update_network_address "$folder" "$reports" || :
    fi
    note_what_is_left "$folder"
    ! is_removal_held_back "$folder" || return 0
    if is_change_cut_off "$folder"; then
        run_extension_recovery "$folder" "$reports" "$installed" "$newest"
        return 0
    fi
    if is_uninstall_asked "$folder"; then
        run_uninstall "$folder" "$reports"
    fi
    if is_factory_reset_asked "$folder"; then
        drop_taken "$folder" "$reports" factory-reset request
        run_factory_reset "$folder" "$reports"
        return
    fi
    if read_taken "$folder" extension-request > /dev/null && ! lock_is_held "$folder/.update/lock"; then
        run_extension_change "$folder" "$reports" "$installed" "$newest"
    elif [ "$requested" = yes ]; then
        run_update "$folder" "$reports" "$installed" "$newest"
    elif is_update_cut_off "$folder" "$reports"; then
        run_update_recovery "$folder" "$reports" "$installed" "$newest"
    elif is_automatic "$folder" && is_time_past "$reports" 3600 && [ -n "$newest" ] && [ "$newest" != "$installed" ] &&
        ! has_just_failed "$reports" "$newest"; then
        run_update "$folder" "$reports" "$installed" "$newest"
    fi
}

# Connects what a container lacks once containers started since the last look, such as after Docker itself started
# again. An update does this itself while it holds the lock.
connect_started_services() {
    local folder=$1 reports=$2 mark tools kept=$1/.update/connected PATH="$PATH"
    ! runs_in_cluster "$folder" && [ -f "$reports/services" ] && ! lock_is_held "$folder/.update/lock" || return 0
    mark=$(cut -f1,4,6 "$reports/services" | cksum)
    [ "$mark" != "$(cat "$kept" 2> /dev/null)" ] || return 0
    printf '%s\n' "$mark" > "$kept"
    (
        tools=$(provide_jq "$folder/.update")
        PATH=${tools:+$tools:}$PATH
        cd "$folder" && connect_running_services
    ) || (cd "$folder" && print_text update.services_not_started) >&2 || :
}

# Has the journal note what a change of an extension left to note, once a minute while something is.
note_what_is_left() {
    local folder=$1 tried now
    (cd "$folder" && has_records) && ! lock_is_held "$folder/.update/lock" || return 0
    tried=$(print_number "$(cat "$folder/.update/noted-at" 2> /dev/null)")
    now=$(date +%s)
    [ $((now - tried)) -ge 60 ] || return 0
    printf '%s\n' "$now" > "$folder/.update/noted-at"
    (cd "$folder" && run_limited "$APP_ANSWER_SECONDS" note_records) > /dev/null 2>&1 || return 0
    notify_update "$folder"
}

# Whether an uninstall or a factory reset is asked while an update, such as ./update.sh by hand, holds the lock; the
# request stays for a later round.
is_removal_held_back() {
    { is_uninstall_asked "$1" || is_factory_reset_asked "$1"; } && lock_is_held "$1/.update/lock"
}

is_uninstall_asked() {
    read_taken "$1" uninstall > /dev/null
}

is_factory_reset_asked() {
    read_taken "$1" factory-reset > /dev/null
}

# The newest commit of the installed branch, read again when a minute passed or an update was asked for; the one read
# before otherwise, also when GitHub does not answer.
newest_commit() {
    local folder=$1 requested=$2 kept=$1/.update checked now tip
    checked=$(print_number "$(cat "$kept/checked" 2> /dev/null)")
    now=$(date +%s)
    if [ "$requested" = no ] && [ $((now - checked)) -lt 60 ]; then
        cat "$kept/newest" 2> /dev/null || :
        return
    fi
    tip=$(branch_tip "$folder")
    [ -z "$tip" ] || printf '%s\n' "$tip" > "$kept/newest"
    printf '%s\n' "$now" > "$kept/checked"
    cat "$kept/newest" 2> /dev/null || :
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
    [ "$(read_taken "$1" auto)" = on ]
}

# Whether the last update ended the given seconds ago or longer, or none ran yet.
is_time_past() {
    local finished
    finished=$(print_number "$(read_status_value "$1" finished)")
    [ $(($(date +%s) - finished)) -ge "$2" ]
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
    ! runs_in_cluster "$folder" || share_reports "$folder" "$1" status
}

# Runs update.sh in the background, with what it prints kept for the Updates page, its step written to the status each
# second while it runs, and its outcome and finish written when it ends.
run_update() {
    local folder=$1 reports=$2 installed=$3 newest=$4 result=updated started target= pid step=
    # Right after a push the newest commit known is still the installed one: the version shows once update.sh names it.
    [ "$newest" = "$installed" ] || target=$newest
    started=$(date +%s)
    start_log "$folder" "$reports" "$target"
    report_status "$folder" "$reports" "$installed" "$newest" yes running "" "$started" "$target" "" "stepped=$started"
    drop_taken "$folder" "$reports" request
    notify_update "$folder"
    follow_log "$folder" "$reports"
    (cd "$folder" && exec sh ./update.sh) >> "$reports/last.log" 2>&1 &
    pid=$!
    watch_update "$folder" "$reports" "$installed" "$newest" "$pid"
    wait "$pid" || result=failed
    step=$(read_status_value "$reports" step)
    target=$(read_status_value "$reports" target)
    end_log "$folder" "$reports" "$result"
    # A request made while the update ran asked for this same update.
    take_requests "$folder" "$reports" request
    drop_taken "$folder" "$reports" request
    [ "$result" = failed ] || step=
    [ "$result" = failed ] || clear_build_cache "$folder"
    installed=$(cat "$folder/.installed-commit" 2> /dev/null || printf '%s' "$installed")
    report_status "$folder" "$reports" "$installed" "$newest" no "$result" "$step" "$started" "$target" \
        "$(date +%s)" "" "$([ "$result" = updated ] && printf yes)"
    notify_update "$folder"
}

# Keeps the status, the log and the open pages up to date while update.sh runs as the given process; the step and the
# target in the status follow its phases: watch_update <folder> <reports> <installed> <newest> <process>
watch_update() {
    local folder=$1 reports=$2 installed=$3 newest=$4 pid=$5 phase reported current rounds=0 started step target stepped
    local run_seen told=unread
    started=$(read_status_value "$reports" started)
    step=$(read_status_value "$reports" step)
    target=$(read_status_value "$reports" target)
    stepped=$(read_status_value "$reports" stepped)
    current=${step:-build}
    while kill -0 "$pid" 2> /dev/null; do
        rounds=$((rounds + 1))
        follow_asked_switches "$folder" "$reports" "$rounds"
        run_seen=$(print_run_marks "$folder")
        if [ "$run_seen" = "$told" ] && [ $((rounds % REFRESH_ROUNDS)) -ne 0 ] && [ $((rounds % NOTICE_ROUNDS)) -ne 0 ]; then
            follow_written_log "$folder" "$reports" "$rounds"
            sleep 1
            continue
        fi
        told=$run_seen
        phase=$(read_phase "$folder")
        reported=$step
        # update.sh takes its phase away as it ends: the last step stays, so a failed update names where it failed.
        [ -z "$phase" ] || step=$(print_step_of_phase "$phase")
        target=$(tip_of_phase "$phase" "$target")
        # The download before the first phase counts as building, and a phase without a step keeps the step before it.
        if [ -n "$step" ] && [ "$step" != "$current" ]; then
            current=$step
            stepped=$(date +%s)
        fi
        report_status "$folder" "$reports" "$installed" "$newest" yes running "$step" "$started" "$target" "" \
            "$(print_run_lines "$folder" "$stepped")"
        if [ "$step" != "$reported" ] || [ $((rounds % NOTICE_ROUNDS)) -eq 0 ]; then
            notify_update "$folder"
        fi
        follow_written_log "$folder" "$reports" "$rounds"
        sleep 1
    done
}

# Prints everything a running update or change marks for its status, without starting a program:
#   print_run_marks <folder>
print_run_marks() {
    local name line marks=
    for name in lock/phase extension/step extension/subject extension/reason extension/detail extension/back \
        extension/ran extension/times; do
        [ -f "$1/.update/$name" ] || continue
        marks="$marks$name:"
        # The update takes its marks away as it goes, also between the look and the read.
        {
            while IFS= read -r line || [ -n "$line" ]; do
                marks="$marks$line;"
            done < "$1/.update/$name"
        } 2> /dev/null || :
    done
    [ ! -f "$1/.update/lock/holds" ] || marks="${marks}holds"
    printf '%s\n' "$marks"
}

# Follows the network switches when the journal asks for one, which holds within a second, and else now and then:
#   follow_asked_switches <folder> <reports> <round>
follow_asked_switches() {
    local requests=$1/storage/installation/requests
    [ -e "$requests/network-switch" ] || [ -L "$requests/network-switch" ] || [ -e "$requests/machine-network" ] ||
        [ -L "$requests/machine-network" ] || [ $(($3 % REFRESH_ROUNDS)) -eq 0 ] || return 0
    follow_network_switches "$1" "$2"
}

# Follows the log when it was written since the last look, and else now and then, as a journal that did not answer still
# waits for its lines: follow_written_log <folder> <reports> <round>
follow_written_log() {
    local mark=$1/.update/log-seen
    # Where times are whole seconds, a log written in the second of the mark is not older than it, and is followed again.
    [ ! "$mark" -nt "$2/last.log" ] || [ $(($3 % REFRESH_ROUNDS)) -eq 0 ] || return 0
    # Marked before the look, so a line written during it counts as new.
    : > "$mark"
    follow_log "$1" "$2"
}

# Whether an update was cut off and can be put right now: nothing holds the lock, it left something to put right, the
# last try is a minute old, and Docker answers or the cluster was reached this round.
is_update_cut_off() {
    ! lock_is_held "$1/.update/lock" && has_unfinished_update "$1" "$2" &&
        [ $(($(date +%s) - $(print_number "$(cat "$1/.update/update-recovery-tried" 2> /dev/null)"))) -ge 60 ] &&
        { runs_in_cluster "$1" || docker info > /dev/null 2>&1; }
}

# Whether the work folder or the status says an update never ended. A change of an extension is put right by itself.
has_unfinished_update() {
    local work=$1/.update/work
    [ ! -d "$work/change" ] || return 1
    [ ! -d "$work/previous" ] && [ ! -f "$work/rolling-app" ] && [ ! -f "$work/held" ] && [ ! -f "$work/dump" ] &&
        [ ! -s "$work/cluster-old-revision" ] || return 0
    [ "$(read_status_value "$2" result)" = running ] && [ -z "$(read_status_value "$2" change)" ]
}

# Has update.sh finish a cut-off update that wrote its commit, or put the release before back, and reports how it ended.
run_update_recovery() {
    local folder=$1 reports=$2 installed=$3 newest=$4 result=updated started target pid step stepped committed=
    target=$(cat "$folder/.update/work/target" 2> /dev/null || read_status_value "$reports" target)
    [ "$target" != "$installed" ] || committed=yes
    started=$(read_status_value "$reports" started)
    stepped=$(date +%s)
    started=${started:-$stepped}
    step=$(read_status_value "$reports" step)
    [ -z "$committed" ] || step=restart
    printf '%s\n' "$stepped" > "$folder/.update/update-recovery-tried"
    report_status "$folder" "$reports" "$installed" "$newest" yes running "$step" "$started" "$target" "" "stepped=$stepped"
    notify_update "$folder"
    (cd "$folder" && JOURNAL_EXTENSION_CHANGE=recover exec sh ./update.sh) >> "$reports/last.log" 2>&1 &
    pid=$!
    watch_update "$folder" "$reports" "$installed" "$newest" "$pid"
    wait "$pid" || result=failed
    installed=$(cat "$folder/.installed-commit" 2> /dev/null || printf '%s' "$installed")
    [ "$result" = failed ] || rm -f "$folder/.update/update-recovery-tried"
    [ "$result" = failed ] || clear_build_cache "$folder"
    # A release that was put back is an update that failed, however well that went.
    if [ -z "$committed" ]; then
        [ "$result" = failed ] ||
            (cd "$folder" && print_text update.failed reason "$(print_text update.interrupted)") >> "$reports/last.log"
        result=failed
    fi
    end_log "$folder" "$reports" "$result"
    [ "$result" = failed ] || step=
    report_status "$folder" "$reports" "$installed" "$newest" no "$result" "$step" "$started" "$target" \
        "$(date +%s)" "" "$([ "$result" = updated ] && printf yes)"
    notify_update "$folder"
}

# Runs update.sh for the change of an extension that was asked, and writes its step and then how it ended. The status
# has no target, as the journal stays on its commit.
run_extension_change() {
    local folder=$1 reports=$2 installed=$3 newest=$4 line change id token result=updated started pid step= reported lines looks=0 run_seen told=unread
    line=$(read_taken "$folder" extension-request) || return 0
    change=${line%% *}
    id=${line#* }
    token=${id#* }
    id=${id%% *}
    started=$(date +%s)
    rm -rf "$folder/.update/extension" "$folder/.update/recovery-tried"
    keep_matching_stop "$folder" "$reports" "$token"
    lines=$(print_extension_lines "$folder" "$change" "$id")
    report_status "$folder" "$reports" "$installed" "$newest" yes running "" "$started" "" "" "$lines"
    notify_update "$folder"
    # The request stays until update.sh has made the folder a recovery finds, so a cut before that runs it again.
    : > "$reports/last.log"
    LOG_SENT=0
    (cd "$folder" && JOURNAL_EXTENSION_CHANGE="$change $id" JOURNAL_EXTENSION_CHANGE_ID="$token" exec sh ./update.sh) >> "$reports/last.log" 2>&1 &
    pid=$!
    while kill -0 "$pid" 2> /dev/null; do
        follow_asked_switches "$folder" "$reports" "$looks"
        if ! runs_in_cluster "$folder"; then
            take_requests "$folder" "$reports" extension-stop
        elif [ "$((looks % 3))" -eq 0 ]; then
            take_cluster_stop "$folder" "$reports"
        fi
        looks=$((looks + 1))
        keep_matching_stop "$folder" "$reports" "$token"
        run_seen=$(print_run_marks "$folder")
        if [ "$run_seen" != "$told" ] || [ $((looks % REFRESH_ROUNDS)) -eq 0 ]; then
            told=$run_seen
            reported=$step
            step=$(read_change_step "$folder")
            lines=$(print_extension_lines "$folder" "$change" "$id")
            report_status "$folder" "$reports" "$installed" "$newest" yes running "$step" "$started" "" "" "$lines"
            [ "$step" = "$reported" ] || notify_update "$folder"
        fi
        follow_written_log "$folder" "$reports" "$looks"
        sleep 1
    done
    wait "$pid" || result=failed
    follow_log "$folder" "$reports"
    drop_taken "$folder" "$reports" extension-request extension-stop
    # A short run can end before the loop read its last step.
    step=$(read_change_step "$folder")
    [ "$result" = failed ] || step=
    lines=$(print_extension_lines "$folder" "$change" "$id")
    report_status "$folder" "$reports" "$installed" "$newest" no "$result" "$step" "$started" "" "$(date +%s)" "$lines"
    notify_update "$folder"
}

# Starts the log of an update anew with the version it goes to: start_log <folder> <reports> <commit or empty>
start_log() {
    local line
    if [ -n "$3" ]; then
        line=$(cd "$1" && print_text updates.log_start commit "$(printf '%.7s' "$3")")
    else
        line=$(cd "$1" && print_text updates.log_start_newest)
    fi
    printf '%s\n' "$line" > "$2/last.log"
    LOG_SENT=0
}

# Ends the log of an update with how it went: end_log <folder> <reports> <result>
end_log() {
    (cd "$1" && print_text "updates.log_$3") >> "$2/last.log"
    follow_log "$1" "$2"
}

# Has the journal send the open pages the lines the log gained since the last time; a journal in a cluster gets the log
# first. A journal that does not answer gets them all with the next ones.
follow_log() {
    local count
    count=$(($(wc -l < "$2/last.log")))
    [ "$count" -gt "$LOG_SENT" ] || return 0
    ! runs_in_cluster "$1" || share_reports "$1" "$2" last.log
    (cd "$1" && run_limited "$APP_ANSWER_SECONDS" run_in_app php artisan journal:update-log-reported "$LOG_SENT") \
        > /dev/null 2>&1 || return 0
    LOG_SENT=$count
}

# Drops a stop that is for another change: keep_matching_stop <folder> <reports> <change id>
keep_matching_stop() {
    [ "$(read_taken "$1" extension-stop)" = "$3" ] || drop_taken "$1" "$2" extension-stop
}

read_change_step() {
    cat "$1/.update/extension/step" 2> /dev/null || :
}

# Whether a change of an extension was cut off and can be put right now: nothing holds the lock, Docker answers, or the
# cluster, which was reached this round, and no earlier try to put it right failed or the next one is due.
is_change_cut_off() {
    [ -d "$1/.update/work/change" ] && ! lock_is_held "$1/.update/lock" &&
        { [ ! -f "$1/.update/recovery-tried" ] || is_release_due "$1"; } &&
        { runs_in_cluster "$1" || docker info > /dev/null 2>&1; }
}

# A journal that stayed closed after a change took over is opened again, at most once a minute.
is_release_due() {
    [ -f "$1/.update/work/change/unreleased" ] &&
        [ $(($(date +%s) - $(print_number "$(cat "$1/.update/recovery-tried")"))) -ge 60 ]
}

# Has update.sh put a cut-off change back, or finish one that already took over, and reports which it was.
run_extension_recovery() {
    local folder=$1 reports=$2 installed=$3 newest=$4 change id result=failed step= lines
    change=$(read_status_value "$reports" change)
    id=$(read_status_value "$reports" id)
    date +%s > "$folder/.update/recovery-tried"
    (cd "$folder" && JOURNAL_EXTENSION_CHANGE=recover exec sh ./update.sh) >> "$reports/last.log" 2>&1 || :
    [ -d "$folder/.update/work/change" ] || rm -f "$folder/.update/recovery-tried"
    if [ -f "$folder/.update/extension/reason" ] || [ -d "$folder/.update/work/change" ]; then
        step=$(read_change_step "$folder")
    else
        result=updated
    fi
    lines=$(print_extension_lines "$folder" "${change:-install}" "$id")
    report_status "$folder" "$reports" "$installed" "$newest" no "$result" "$step" \
        "$(read_status_value "$reports" started)" "" "$(date +%s)" "$lines"
    notify_update "$folder"
}

# The lines of the status that only a run for an extension has: print_extension_lines <folder> <change> <id>
print_extension_lines() {
    local name
    printf 'change=%s\nid=%s\n' "$2" "$3"
    for name in subject reason detail back ran times; do
        [ ! -f "$1/.update/extension/$name" ] || printf '%s=%s\n' "$name" "$(cat "$1/.update/extension/$name")"
    done
}

# Removes the journal from the machine, and Docker when the request asks for it; the updater ends with it.
run_uninstall() {
    local removes_docker
    removes_docker=$(read_taken "$1" uninstall)
    # Docker goes only while it still holds nothing but this journal, as written this round.
    [ "$(cat "$2/docker-alone")" = yes ] || removes_docker=no
    drop_taken "$1" "$2" uninstall request factory-reset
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

# Notifies the journal that its update started, moved on a step, still works or ended, so every open page shows it; a
# journal that does not answer reads the status when its pages are next loaded.
notify_update() {
    (cd "$1" && run_limited "$APP_ANSWER_SECONDS" run_in_app php artisan journal:update-reported) > /dev/null 2>&1 || :
}

# Writes which sign-ins this machine has, and notifies the journal when they changed. The machine of a
# cluster is of no user, so it does not look there.
write_sign_ins() {
    ! runs_in_cluster "$1" || return 0
    ! write_found_sign_ins "$1" "$2" || notify_update "$1"
}

# After an update, clears what the build left when the journal's setting says so; the next update then builds anew.
clear_build_cache() {
    [ "$(read_taken "$1" build-cache)" = clear ] || return 0
    clear_image_cache "$1" "$(read_setting JOURNAL_CLUSTER "$1")"
}

# The status lines of a running update beside its step, with whether it waits for the agents to end:
#   print_run_lines <folder> <when the step began>
print_run_lines() {
    printf 'stepped=%s\n' "$2"
    [ ! -f "$1/.update/lock/holds" ] || printf 'holds=yes\n'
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
