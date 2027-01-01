#!/bin/sh
# Builds an extension into the running journal, tries it and switches over, or puts everything back. Sourced by
# update.sh, which runs it in place of an update when JOURNAL_EXTENSION_CHANGE names a change. What the updater passes on
# to the journal's pages goes in .update/extension, one file a value.

# How long one step may take before it counts as failed.
EXTENSION_STEP_SECONDS=${JOURNAL_EXTENSION_STEP_SECONDS:-1800}

# What a try may take of the machine, and what its programs may not do.
TRY_LIMITS='--memory 1g --memory-swap 1g --cpus 1 --pids-limit 512 --log-driver none'
TRY_DATABASE_LIMITS='--memory 2g --memory-swap 2g --cpus 1 --pids-limit 512 --log-driver none'
# The journal's own images are here or nowhere: whoever holds their name elsewhere is never asked.
TRY_RIGHTS='--pull never --cap-drop ALL --security-opt no-new-privileges'
# How often the end of a stopped step is looked for before its client is ended the hard way.
MOST_END_LOOKS=40
# The most bytes that are kept of what one command of a try prints.
MOST_TRY_BYTES=1048576

# Runs a command of a try as run_stoppable does and keeps the first bytes of what it prints; fails when it does, or
# printed more than that: run_try <file> <most bytes> <command>...
run_try() {
    local file=$1 most=$2 status
    shift 2
    {
        status=0
        run_stoppable "$@" 2>&1 || status=$?
        echo "$status" > "$file.status"
    } | head -c "$most" > "$file"
    [ "$(cat "$file.status" 2> /dev/null)" = 0 ] && [ "$(wc -c < "$file")" -lt "$most" ]
}

run_extension_change() {
    local folder=$1 work=$2 lock=$3 installed=$4 action value
    action=${JOURNAL_EXTENSION_CHANGE%% *}
    value=${JOURNAL_EXTENSION_CHANGE#* }
    clear_extension_state
    choose_try_place
    mkdir -p "$work/change"
    printf '%s\n' "$installed" > "$work/target"
    # From here a cut-off change is found and recovered, so the updater need not run its request again. A cluster can still
    # hand the same one over later, so it is kept to know it by.
    [ ! -f .update/requests/extension-request ] || mv -f .update/requests/extension-request .update/change-taken
    if runs_in_cluster "$folder"; then
        with_cluster_settings run_cluster_extension_change "$folder" "$work" "$lock" "$installed" "$action" "$value"
    else
        run_change "$folder" "$work" "$lock" "$installed" "$action" "$value"
    fi
}

# Runs the change that was asked: run_change <folder> <work> <lock> <installed> <change> <what it is for>
run_change() {
    local folder=$1 work=$2 lock=$3 installed=$4 action=$5 value=$6
    case $action in
        install | uninstall-keep | uninstall-delete)
            is_change_id "$value" || refuse_change "$work" refused update.extension_unsupported
            # A change builds on what the journal knows, so it first notes what it has yet to.
            note_records || refuse_change "$work" unnoted update.extension_unnoted ;;
    esac
    case $action in
        install) install_extension "$folder" "$work" "$lock" "$installed" "$value" ;;
        uninstall-keep) uninstall_extension "$folder" "$work" "$lock" "$installed" keep "$value" ;;
        uninstall-delete) uninstall_extension "$folder" "$work" "$lock" "$installed" delete "$value" ;;
        remove) remove_extension "$folder" "$work" "$lock" "$installed" "$value" ;;
        *) refuse_change "$work" unsupported update.extension_unsupported ;;
    esac
}

# Uninstalls what an owner approved: the journal without it takes over first, and only then is its data noted as
# kept, or backed up and deleted.
uninstall_extension() {
    local folder=$1 work=$2 lock=$3 installed=$4 data=$5 id=$6
    printf '%s\n' "$id" > "$work/change/removal"
    printf '%s\n' "$data" > "$work/change/data"
    mark_change "$lock" fetch
    PATH=$(add_tools "$(provide_jq "$work")")
    fetch_removal "$work" "$id" "$data"
    ! is_installed_extension "$(cat "$work/package")" || take_out_extension "$work" "$lock" "$installed"
    keep_record "kept-$id" journal:keep-extension-data "$id"
    note_records || print_text update.extension_kept_unnoted >&2
    if [ "$data" = keep ]; then
        finish_change "$folder" "$work" update.extension_removed
        return
    fi
    delete_extension_data "$folder" "$work" "$lock" "$installed" "$id"
    finish_change "$folder" "$work" update.extension_deleted
}

# Takes an extension out from the machine, without asking the journal anything.
remove_extension() {
    local folder=$1 work=$2 lock=$3 installed=$4 package=$5
    is_package_name "$package" || refuse_change "$work" refused update.extension_unknown
    : > "$work/change/removal"
    PATH=$(add_tools "$(provide_jq "$work")")
    is_installed_extension "$package" || refuse_change "$work" refused update.extension_unknown
    printf '%s' "$package" > "$work/package"
    take_out_extension "$work" "$lock" "$installed"
    finish_change "$folder" "$work" update.extension_removed
}

take_out_extension() {
    local work=$1 lock=$2 installed=$3
    print_text update.extension_uninstalling
    mark_change "$lock" build
    make_change_space "$work"
    drop_extension "$work" || fail_change "$work" files update.extension_files
    build_extension "$work"
    check_extension "$work"
    mark_change "$lock" switch
    switch_over "$work" "$installed"
}

# Reads from the journal what the yes was to, and refuses a yes to something else.
fetch_removal() {
    local work=$1 id=$2 data=$3 tab name value
    check_stop "$work"
    run_try "$work/removal" 4000 run_in_app php artisan journal:extension-removal "$id" \
        "${JOURNAL_EXTENSION_CHANGE_ID:-}" < /dev/null || {
        print_log "$work/removal" >&2 || :
        refuse_change "$work" refused update.extension_refused
    }
    tab=$(printf '\t')
    while IFS="$tab" read -r name value; do
        case $name in
            @package | @key | @data | @backup) printf '%s' "$value" > "$work/${name#@}" ;;
        esac
    done < "$work/removal"
    is_package_name "$(cat "$work/package" 2> /dev/null)" && is_key "$(cat "$work/key" 2> /dev/null)" &&
        [ "$(cat "$work/data" 2> /dev/null)" = "$data" ] || refuse_change "$work" refused update.extension_refused
    note_change subject "$(cat "$work/key")"
}

# The backup is made unless the approval ruled it out. A delete that fails leaves the data, and nothing is put back.
delete_extension_data() {
    local folder=$1 work=$2 lock=$3 installed=$4 id=$5
    print_text update.extension_deleting
    if [ "$(cat "$work/backup" 2> /dev/null)" != no ]; then
        mark_change "$lock" backup
        write_backup "$folder/backups" "$installed" || stop_removal "$work" backup update.backup_failed
    fi
    mark_change "$lock" tables
    delete_kept_data "$work" "$id" || stop_removal "$work" delete update.extension_delete
    : > "$work/change/deleted"
}

delete_kept_data() {
    if runs_in_cluster .; then
        delete_cluster_extension_data "$1" "$2"
    else
        ask_journal journal:delete-extension-data "$2"
    fi
}

stop_removal() {
    note_change reason "$2"
    print_text "$3" >&2
    clear_work "$1"
    exit 1
}

ask_journal() {
    run_in_app php artisan "$@" < /dev/null
}

# A removal that was cut off once the new version ran: its data is noted as kept, and one that was to be deleted
# stays and is reported.
finish_removal() {
    local work=$1 id answer
    id=$(cat "$work/change/removal")
    [ -n "$id" ] || return 0
    if [ ! -f "$work/change/deleted" ]; then
        # The journal answers deleted for data whose deletion was committed before the script could note it.
        if answer=$(ask_journal journal:keep-extension-data "$id"); then
            [ "$answer" != deleted ] || : > "$work/change/deleted"
            rm -f "$UNNOTED_FOLDER/kept-$id"
        else
            keep_record "kept-$id" journal:keep-extension-data "$id"
            print_text update.extension_kept_unnoted >&2
        fi
    fi
    [ "$(cat "$work/change/data")" != delete ] || [ -f "$work/change/deleted" ] || note_change reason delete
}

install_extension() {
    local folder=$1 work=$2 lock=$3 installed=$4 version=$5
    printf '%s\n' "$version" > "$work/change/version"
    print_text update.extension_change
    mark_change "$lock" fetch
    PATH=$(add_tools "$(provide_jq "$work")")
    fetch_extension "$work" "$version"
    has_try_memory || fail_change "$work" memory update.extension_memory
    mark_change "$lock" build
    make_change_space "$work"
    place_extension "$work" "$version" || fail_change "$work" files update.extension_files
    build_extension "$work"
    check_extension "$work"
    mark_change "$lock" backup
    check_stop "$work"
    make_backup "$work" "$folder/backups" "$installed"
    mark_change "$lock" try
    try_on_copy "$work" "$version" "$BACKUP_FILE"
    ! changes_running_tables "$work" || try_again_held "$folder" "$work" "$lock" "$installed" "$version"
    mark_change "$lock" tables
    make_real_tables "$work" "$version"
    mark_change "$lock" switch
    switch_over "$work" "$installed"
    finish_change "$folder" "$work"
}

# Whether an update has migrations, so tables that the running version writes in are replaced.
changes_running_tables() {
    [ -f "$1/change/update" ] && [ -s "$1/change/migrations" ]
}

# The one difference of such an update: new work waits, everything that writes stops, and the try is made once more on a
# backup of that moment, so what was written since the first one is in the new tables too.
try_again_held() {
    local folder=$1 work=$2 lock=$3 installed=$4 version=$5
    print_text update.extension_holding
    note_change reason busy
    ensure_idle "${JOURNAL_UPDATE_WORK_WAIT:-1800}" || fail_change "$work" busy update.work_started
    if runs_in_cluster .; then
        hold_cluster_work "$work" || fail_change "$work" busy update.not_stopped
    else
        hold_new_work "$work"
    fi
    ensure_idle "${JOURNAL_UPDATE_HELD_WAIT:-120}" || fail_change "$work" busy update.work_started
    stop_change_writers "$work" || fail_change "$work" busy update.not_stopped
    mark_change "$lock" backup
    check_stop "$work"
    make_backup "$work" "$folder/backups" "$installed"
    mark_change "$lock" try
    try_on_copy "$work" "$version" "$BACKUP_FILE"
}

stop_change_writers() {
    if runs_in_cluster .; then
        close_running_tables "$1"
    else
        stop_writers
    fi
}

# Starts what was stopped and lets new work in again.
release_held_journal() {
    [ -f "$1/held" ] || return 0
    if runs_in_cluster .; then
        release_cluster_work "$1"
        return
    fi
    start_behind_front_door > /dev/null 2>&1 || return 1
    shared_maintenance up || return 1
    release_new_work || is_without_asking || return 1
    rm -f "$1/held"
}

make_backup() {
    write_backup "$2" "$3" || fail_change "$1" backup update.backup_failed
}

make_real_tables() {
    local work=$1 version=$2
    check_stop "$work"
    # What goes into the database now was made by the extension, so from here it counts as having run.
    note_change ran yes
    load_extension_tables "$work" || {
        fail_unrun_try "$work" "$work/load.log"
        fail_after_stop "$work" load update.extension_load
    }
}

# Step 11: the new app starts beside the old one and takes over once it is healthy. It holds nothing to make, and runs
# on the same files of the release, so those checks of an update are passed over.
switch_over() {
    local work=$1 installed=$2
    if runs_in_cluster .; then
        switch_cluster_over "$work" "$installed"
    else
        roll_change "$work" "$installed"
    fi
    rm -f .update/extension/reason
    [ -f "$work/change/removal" ] ||
        keep_extension_list "$work" "$(cat "$work/change/version")" || print_text update.extension_list >&2
}

roll_change() {
    local work=$1 installed=$2 old
    check_stop "$work"
    keep_plugin_releases . || fail_change "$work" start update.releases_not_kept
    old=$(docker compose ps -q app) || fail_change "$work" start update.app_unhealthy
    case $old in '' | *[!0-9a-f]*) fail_change "$work" start update.app_unhealthy ;; esac
    docker compose exec -T web test -S "$FRONT_DOOR_SOCKET" > /dev/null 2>&1 ||
        fail_change "$work" start update.app_unhealthy
    print_extensions_mark > "$work/change/to"
    printf '%s\n' "$old" > "$work/rolling-app"
    note_change reason start
    start_rolling_release "$work" "$installed"
}

# A change that took over stays, with all a recovery needs, until the journal takes work again.
keep_for_release() {
    : > "$1/change/unreleased"
    note_change reason release
    print_text update.services_not_restarted >&2
}

finish_change() {
    release_held_journal "$2" || {
        keep_for_release "$2"
        exit 1
    }
    drop_answered_tables "$2"
    if runs_in_cluster "$1"; then
        finish_cluster_change "$2"
    else
        check_installed_service_memory "$1" "$2" || :
        clear_old_versions "$(count_update_hours "$2")h"
    fi
    clear_old_dumps "$1/backups"
    clear_work "$2"
    print_text "${3:-update.extension_done}"
}

# The tables of before go only once the new version answered; until then they can still be found.
drop_answered_tables() {
    [ -s "$1/change/kept" ] || [ -f "$1/change/update" ] || return 0
    ! journal_answers || drop_replaced_tables "$1" || :
}

# Takes the files over and writes them aside; nothing of the installation changes yet.
fetch_extension() {
    local work=$1 version=$2
    check_stop "$work"
    receive_extension_files "$version" "$work" || {
        print_cause "$(cat "$work/received" "$work/refusal" 2> /dev/null)" >&2 || :
        refuse_change "$work" refused update.extension_refused
    }
    unpack_extension_files "$work" || refuse_change "$work" files update.extension_files
    note_change subject "$(cat "$work/key")"
    ! is_installed_extension "$(cat "$work/package")" || : > "$work/change/update"
}

make_change_space() {
    date +%s > "$1/started"
    if runs_in_cluster .; then
        make_cluster_change_space "$1" || fail_change "$1" space update.extension_space
        return 0
    fi
    ! has_build_space || return 0
    print_text update.clearing_space
    clear_old_versions 1h
    has_build_space || fail_change "$1" space update.extension_space
}

# Builds the images with the extension in. Each one they replace is kept as :previous, which holds it in Docker, and its
# id is written down.
build_extension() {
    local work=$1 service image id key status built=yes
    if runs_in_cluster .; then
        build_cluster_extension "$work"
        return
    fi
    check_stop "$work"
    docker compose config | list_built_images > "$work/images"
    [ -s "$work/images" ] || fail_change "$work" build update.extension_build
    : > "$work/image-ids"
    while read -r service image; do
        id=$(docker image inspect --format '{{.Id}}' "$image") || fail_change "$work" build update.extension_build
        docker tag "$image" "$image:previous" || fail_change "$work" build update.extension_build
        printf '%s %s\n' "$image" "$id" >> "$work/image-ids"
    done < "$work/images"
    print_text update.building
    key=$(read_github_key) || key=
    JOURNAL_GITHUB_KEY=$key
    export JOURNAL_GITHUB_KEY
    {
        status=0
        build_compose_images "$work/images" run_stoppable 2>&1 || status=$?
        echo "$status" > "$work/build.status"
    } | clean_output
    [ "$(cat "$work/build.status" 2> /dev/null)" = 0 ] || built=
    unset JOURNAL_GITHUB_KEY
    [ -n "$built" ] || fail_after_stop "$work" build update.extension_build
}

# Try 1: the new image starts with no network, no database, no folder and no setting of this journal.
check_extension() {
    local work=$1 image
    check_stop "$work"
    image=$(sed -n 's/^app //p' "$work/images")
    remove_try_containers
    # The limits are options, each a word of its own.
    # shellcheck disable=SC2086
    if ! run_try "$work/check.log" "$MOST_TRY_BYTES" try_docker run --rm --network none --name "$(print_try_name check)" --label "$(print_installation_label)" \
        $TRY_LIMITS $TRY_RIGHTS -e JOURNAL_WITHOUT_DATABASE=yes -e "APP_KEY=base64:$(random_base64 32)" \
        "$image" php artisan journal:check-extension --installing "$(cat "$work/package")"; then
        print_log "$work/check.log"
        fail_unrun_try "$work" "$work/check.log"
        note_change detail "$(grep -m 1 . "$work/check.log" || :)"
        fail_after_stop "$work" check update.extension_check
    fi
}

# Ends the change when the command of a try was not run, as its exit says: Docker could not make the container, or the
# program in it could not start. fail_unrun_try <work> <log>
fail_unrun_try() {
    local work=$1 log=$2
    case $(cat "$log.status" 2> /dev/null) in 125 | 126 | 127) ;; *) grep -q '^ctr: ' "$log" || return 0 ;; esac
    check_stop "$work"
    note_change detail "$(grep -m 1 -e '^docker: ' -e '^ctr: ' -e '^Error' "$log" || grep -m 1 . "$log" || :)"
    fail_change "$work" try update.extension_no_try
}

# The names of the containers of the tries: print_try_name <what>
print_try_name() {
    local project
    project=$(read_setting COMPOSE_PROJECT_NAME)
    printf '%s-extension-%s\n' "${project:-journal}" "$1"
}

remove_try_containers() {
    local name
    for name in check app db; do
        try_docker rm -f -v "$(print_try_name "$name")" > /dev/null 2>&1 || :
    done
}

# Ends a change that changed nothing yet: refuse_change <work> <reason> <text>
refuse_change() {
    fail_change "$@"
}

# A step that failed because Stop was pressed is stopped, not failed: fail_after_stop <work> <reason> <text>
fail_after_stop() {
    check_stop "$1"
    fail_change "$@"
}

# Notes why, puts everything back and ends: fail_change <work> <reason> <text>. A step that was ended for a full disk
# failed for that.
fail_change() {
    local work=$1 reason=$2 text=$3
    if [ -f .update/extension/full ]; then
        reason=space
        text=update.extension_space
    fi
    note_change reason "$reason"
    abort_update "$work" "$(print_text "$text")"
}

# Puts back what the change made, and says that everything is back only when it was seen to be.
abort_change() {
    local work=$1 back=yes
    print_text update.extension_failed reason "$2" >&2
    # A later try to put back gives the same why.
    printf '%s\n' "$2" > "$work/change/failed"
    note_time back
    remove_try_containers
    [ ! -f "$work/rolling-app" ] || abandon_rolling_release "$work" || back=
    ! runs_in_cluster . || put_back_cluster_change "$work" || back=
    restore_change_images "$work" || back=
    undo_extension_tables "$work" || back=
    restore_extensions "$work" || back=
    # A journal whose tables are not back stays closed to new work.
    [ -z "$back" ] || release_held_journal "$work" || back=
    [ -z "$back" ] || journal_answers || back=
    report_back "$back"
    [ -z "$back" ] || drop_change_leftovers "$work"
    exit 1
}

# Once all is back, nothing of the kept images, the files, the dumps and the passwords of this change is needed.
drop_change_leftovers() {
    [ ! -s "$1/image-ids" ] || runs_in_cluster . || remove_previous_tags
    clear_old_dumps backups
    clear_work "$1"
}

report_back() {
    if [ -z "$1" ]; then
        print_text update.extension_not_back >&2
    elif [ -f .update/extension/ran ]; then
        note_change back yes
        print_text update.extension_ran_back >&2
    else
        note_change back yes
        print_text update.extension_back >&2
    fi
}

# Gives each image the change built the one it had before, and sees by its id that it is that one.
restore_change_images() {
    local image id now
    [ -f "$1/image-ids" ] || return 0
    if runs_in_cluster .; then
        drop_cluster_change_image "$1"
        return
    fi
    while read -r image id; do
        docker tag "$image:previous" "$image" 2> /dev/null || return 1
        now=$(docker image inspect --format '{{.Id}}' "$image") || return 1
        [ "$now" = "$id" ] || return 1
    done < "$1/image-ids"
}

journal_answers() {
    local port
    if runs_in_cluster .; then
        cluster_answers
        return
    fi
    port=$(read_setting APP_PORT)
    wait_for_up "http://127.0.0.1:${port:-54700}" "${JOURNAL_UPDATE_WAIT:-600}"
}

# A cut-off change holds when .installed-extensions names what it went to, else it is put back. One that failed by
# itself keeps why it did; only one that was cut off says so.
recover_extension_change() {
    local work=$1 why
    choose_try_place
    if [ -f "$work/change/to" ] && [ "$(cat .installed-extensions 2> /dev/null)" = "$(cat "$work/change/to")" ]; then
        remove_try_containers
        [ ! -f "$work/rolling-app" ] || finish_rolling_release "$work"
        [ ! -s "$work/cluster-old-revision" ] ||
            switch_cluster_release "$work" "$(print_app_tag . "$(cat "$work/target")")"
        # The new version holds, so nothing noted on the way counts as a failure.
        rm -f .update/extension/reason .update/extension/detail
        if [ -f "$work/change/removal" ]; then
            PATH=$(add_tools "$(provide_jq "$work")")
            finish_removal "$work"
        else
            release_held_journal "$work" || {
                keep_for_release "$work"
                return 1
            }
            drop_answered_tables "$work"
            keep_extension_list "$work" "$(cat "$work/change/version")" || print_text update.extension_list >&2
        fi
        return 0
    fi
    # What was noted about the extension and whether it ran stays.
    rm -f .update/extension/back
    if [ -f "$work/change/failed" ]; then
        why=$(cat "$work/change/failed")
    else
        rm -f .update/extension/reason .update/extension/detail
        note_change reason interrupted
        why=$(print_text update.extension_interrupted)
    fi
    (abort_change "$work" "$why") || :
    [ -f .update/extension/back ]
}

clear_extension_state() {
    rm -rf .update/extension
}

# Keeps a value for the updater, as one line of plain text of at most 500 characters: note_change <name> <value>
note_change() {
    mkdir -p .update/extension
    # The cut after 500 bytes can leave half a letter, which iconv drops where the machine has it.
    printf '%s' "$2" | LC_ALL=C tr '\n\t' '  ' | LC_ALL=C tr -d '\000-\037\177' | head -c 500 |
        { iconv -c -f UTF-8 -t UTF-8 2> /dev/null || cat; } > ".update/extension/$1" || :
    printf '\n' >> ".update/extension/$1"
}

# Drops the characters that steer a terminal from text of an extension, read from standard input.
clean_output() {
    LC_ALL=C tr -d '\000-\010\013-\037\177'
}

print_log() {
    clean_output < "$1"
}

# Marks the step the journal shows.
mark_change() {
    mark_phase "$1" "extension-$2"
    note_change step "$2"
    note_time "$2"
}

# Adds when a part started to the times of the steps, such as fetch:1767000000,build:1767000042.
note_time() {
    local times
    times=$(cat .update/extension/times 2> /dev/null) || times=
    note_change times "${times:+$times,}$1:$(date +%s)"
}

# The Stop button of the journal's page, taken by the updater: it names the change it stops, on a line of its own.
is_stopped() {
    local asked
    [ -n "${JOURNAL_EXTENSION_CHANGE_ID:-}" ] && [ -f .update/requests/extension-stop ] || return 1
    IFS= read -r asked < .update/requests/extension-stop && [ "$asked" = "$JOURNAL_EXTENSION_CHANGE_ID" ]
}

check_stop() {
    ! is_stopped || fail_change "$1" stopped update.extension_stopped
}

has_k3s_disk() {
    [ "$TRIES_IN_K3S" = yes ] || { runs_in_cluster . && [ -d "${JOURNAL_K3S_DATA:-/var/lib/rancher}" ]; }
}

# Whether the machine has the gigabytes of memory a try may take, and one more; yes where it does not say.
has_try_memory() {
    local free
    [ "$TRIES_IN_K3S" = yes ] || return 0
    free=$(sed -n 's/^MemAvailable: *\([0-9][0-9]*\) kB$/\1/p' "${JOURNAL_MEMORY_FACTS:-/proc/meminfo}" 2> /dev/null)
    [ -z "$free" ] || [ "$free" -ge $((4 * 1048576)) ]
}

# The gigabytes a step leaves free: in k3s the share of its disk.
read_step_space_needed() {
    if has_k3s_disk; then
        read_k3s_share
    else
        printf '%s\n' "$STEP_SPACE_NEEDED"
    fi
}

# The whole gigabytes free for Docker while a step runs. Where its folder cannot be read, as on a Mac, the copy's
# database is asked; nothing before there is one. For a journal in the k3s of this machine it is the disk of that k3s.
read_step_room() {
    local free
    if has_k3s_disk; then
        read_k3s_room
        return
    fi
    free=$(read_free_gigabytes)
    [ -n "$free" ] || free=$(try_docker exec "$(print_try_name db)" df -Pk /var/lib/postgresql 2> /dev/null |
        print_free_gigabytes)
    printf '%s\n' "$free"
}

# Looks at the room on the disk every ten rounds, or every second one in k3s, where a full disk ends the pods of the
# journal, and notes it when there is too little.
is_disk_full() {
    local free every=10
    [ "$TRIES_IN_K3S" = no ] || every=2
    [ $(($1 % every)) -eq $((every - 1)) ] || return 1
    free=$(read_step_room)
    [ -n "$free" ] && [ "$free" -lt "$(read_step_space_needed)" ] && mkdir -p .update/extension && : > .update/extension/full
}

# Runs a command that can be stopped from the journal's page; fails when it was, took too long or filled the disk.
run_stoppable() {
    run_watched is_step_over end_step "${JOURNAL_EXTENSION_BEAT:-1}" "$@"
}

is_step_over() {
    is_stopped || [ "$1" -ge "$EXTENSION_STEP_SECONDS" ] || is_disk_full "$1"
}

# Ends a step with what it runs. The container of a try hangs under Docker or k3s and not under its client, and its first
# program need not listen to a request to stop, so it is taken away until both are gone: end_step <process> <seconds>
end_step() {
    local looks=0
    stop_process_tree "$1"
    while :; do
        remove_try_containers
        kill -0 "$1" 2> /dev/null || has_try_containers || break
        [ "$looks" -lt "$MOST_END_LOOKS" ] || stop_at_once "$1"
        [ "$looks" -le "$MOST_END_LOOKS" ] || return 0
        looks=$((looks + 1))
        sleep "$2"
    done
    wait "$1" 2> /dev/null || :
}

# The id of a version: 26 small letters and digits.
is_change_id() {
    local LC_ALL=C
    case $1 in *[!0-9a-z]*) return 1 ;; esac
    [ "${#1}" -eq 26 ]
}
