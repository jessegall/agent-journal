# Hands a fixed start received by a machine to the terminal launcher after its copy and client files are present.

start_on_machine() {
    local reply=$1 state=$2 origin=$3 values session digest run offer
    values=$(HOME=/dev/null jq -ec '.start | objects' "$reply") || return 1
    session=$(printf '%s' "$values" | HOME=/dev/null jq -er '.session | select(test("^[0-9a-z]{26}$"))') || return 1
    run="$state/runs/$session"
    if [ -f "$run/started" ]; then
        printf '%s\n' "$session"
        return 0
    fi

    mkdir -p "$run" || return 1
    [ ! -d "$run/claim" ] && [ ! -e "$run/stop" ] || return 1
    take_prepare_lock "$run" || return 1
    offer="$run/preparing/reply.json"
    if ! cp "$reply" "$offer"; then
        rmdir "$run/preparing"
        return 1
    fi

    digest=$(HOME=/dev/null jq -r '.clientDigest // ""' "$offer")
    prepare_machine_run "$state" "$run" "$digest" "$origin" "$offer" "$values" "$$" \
        >> "$run/prepare.log" 2>&1 &
    if [ -d "$run/preparing" ]; then
        printf '%s\n' "$!" > "$run/preparing/pid"
        note_machine_process "$run/preparing/process" "$!" || :
    fi
    return 1
}

take_prepare_lock() {
    local directory="$1/preparing" holder
    remove_unowned_lock "$directory"
    if mkdir "$directory" 2> /dev/null; then
        return 0
    fi

    holder=$(cat "$directory/pid" 2> /dev/null) || return 1
    case "$holder" in '' | 0 | 1 | *[!0-9]*) return 1 ;; esac
    kill -0 "$holder" 2> /dev/null && return 1
    rm -f -- "$directory/reply.json" "$directory/pid" "$directory/process" && rmdir "$directory" && mkdir "$directory"
}

prepare_machine_run() (
    local state=$1 run=$2 digest=$3 origin=$4 offer=$5 values=$6 worker_pid=$7
    trap 'rm -f -- "$offer" "$run/preparing/pid" "$run/preparing/process"; rmdir "$run/preparing"' 0
    kill -0 "$worker_pid" 2> /dev/null || return 1
    install_machine_client "$state" "$digest" "$origin" "$offer" || return 1
    install_missing_driver "$(printf '%s' "$values" | HOME=/dev/null jq -r '.driver')" "$run" || return 1
    prepare_machine_copy "$state/client/$digest" "$run" "$origin" "$offer" || return 1
    admit_machine_start "$offer" || return 1
    run_machine_preparation "$run"
    apply_machine_snapshot "$state/client/$digest" "$run" || return 1
    kill -0 "$worker_pid" 2> /dev/null || return 1
    [ ! -e "$run/stop" ] || return 1
    admit_machine_start "$offer" || return 1
    mkdir "$run/claim" 2> /dev/null || return 1
    launch_machine_agent "$state" "$run" "$digest" "$values" "$worker_pid"
)

# Checks the current lease again after a download, as a second worker may have checked in since it began.
admit_machine_start() {
    local offer=$1 body session
    session=$(HOME=/dev/null jq -er '.start.session' "$offer") || return 1
    body=$(reading "$machine" "$worker" "$folder") || return 1
    send_signed "$key" --fail --max-time 12 --header 'Content-Type: application/json' --header 'Accept: application/json' \
        --data-binary "$body" "$address/machines/next" | HOME=/dev/null jq -e --arg session "$session" \
        '.status == "online" and .start.session == $session' > /dev/null
}

prepare_machine_copy() (
    local client=$1 run=$2 origin=$3 reply=$4 address branch commit size digest token bundle temporary received base
    . "$client/lib/private-paths.sh"
    . "$client/lib/branch-bundle.sh"
    . "$client/lib/bundle-parts.sh"
    . "$client/lib/private-bundle.sh"

    HOME=/dev/null jq -e '.project | objects' "$reply" > "$run/project.json" || return 1
    token=$(HOME=/dev/null jq -er '.start.token | select(test("^[A-Za-z0-9]{64}$"))' "$reply") || return 1
    if [ -e "$run/copy/.git" ]; then
        confirm_private_delivery "$run" "$token" "$origin"
        return $?
    fi
    address=$(bundle_address "$origin" "$(HOME=/dev/null jq -r '.projectId' "$run/project.json")" "$(HOME=/dev/null jq -r '.bundleId' "$run/project.json")") || return 1
    branch=$(HOME=/dev/null jq -er '.branch | strings' "$run/project.json") || return 1
    commit=$(HOME=/dev/null jq -er '.commit | strings' "$run/project.json") || return 1
    size=$(HOME=/dev/null jq -er '.bytes | numbers' "$run/project.json") || return 1
    digest=$(HOME=/dev/null jq -er '.digest | strings' "$run/project.json") || return 1
    [ "$(free_disk "$run")" -ge "$(( (size + 1048575) / 1048576 ))" ] || return 1
    bundle=$(download_bundle "$token" "$address" "$run/download" "$size" "$digest") || return 1

    temporary=$(mktemp -d "$run/copy.XXXXXX") || return 1
    trap 'rm -rf -- "$temporary"' 0
    received=$(unpack_branch_bundle "$bundle" "$branch" "$temporary" "$(cat "$client/private-files")") || return 1
    [ "$received" = "$commit" ] || return 1
    if HOME=/dev/null jq -e '.snapshot == true' "$run/project.json" > /dev/null; then
        base=$(bundle_git -C "$temporary" rev-parse --verify "$commit^1") || return 1
        bundle_git -C "$temporary" reset --quiet --hard "$base" || return 1
        printf '%s\n' "$commit" > "$run/snapshot"
    fi
    install_machine_extras "$run" "$token" "$origin" "$temporary" || return 1
    mv "$temporary" "$run/copy" && confirm_private_delivery "$run" "$token" "$origin"
)

apply_machine_snapshot() (
    local client=$1 run=$2 commit base
    [ -s "$run/snapshot" ] && [ ! -e "$run/snapshot-applied" ] || return 0
    . "$client/lib/branch-bundle.sh"
    commit=$(cat "$run/snapshot") || return 1
    base=$(bundle_git -C "$run/copy" rev-parse --verify "$commit^1") || return 1
    bundle_git -C "$run/copy" read-tree -m -u "$base" "$commit" || return 1
    restore_branch_snapshot "$run/copy" "$commit" || return 1
    HOME=/dev/null jq --arg base "$base" '.commit = $base' "$run/project.json" > "$run/project.next" || return 1
    mv -f "$run/project.next" "$run/project.json" && : > "$run/snapshot-applied"
)

install_machine_extras() {
    local run=$1 token=$2 origin=$3 copy=$4 address project digest size bundle
    HOME=/dev/null jq -e '.extras | objects' "$run/project.json" > "$run/extras.json" || return 0
    project=$(HOME=/dev/null jq -er '.projectId' "$run/project.json") || return 1
    address=$(bundle_address "$origin" "$project" "$(HOME=/dev/null jq -er '.bundleId' "$run/extras.json")") || return 1
    digest=$(HOME=/dev/null jq -er '.digest' "$run/extras.json") || return 1
    size=$(HOME=/dev/null jq -er '.bytes' "$run/extras.json") || return 1
    HOME=/dev/null jq -er '.paths[]' "$run/extras.json" > "$run/extras-paths" || return 1
    bundle=$(download_bundle "$token" "$address" "$run/extras-download" "$size" "$digest") || return 1
    install_private_files "$copy" "$bundle" "$run/extras-paths"
}

confirm_private_delivery() {
    local run=$1 token=$2 origin=$3 project address digest
    [ -s "$run/extras.json" ] && [ ! -f "$run/extras-delivered" ] || return 0
    project=$(HOME=/dev/null jq -er '.projectId' "$run/project.json") || return 1
    address=$(bundle_address "$origin" "$project" "$(HOME=/dev/null jq -er '.bundleId' "$run/extras.json")") || return 1
    digest=$(HOME=/dev/null jq -er '.digest' "$run/extras.json") || return 1
    send_signed "$token" --fail --max-time 10 --data-urlencode "digest=$digest" \
        --output /dev/null "$address/published" || return 1
    : > "$run/extras-delivered"
    rm -rf -- "$run/extras-download"
}

run_machine_preparation() {
    local run=$1 command child result=success
    [ ! -e "$run/prepare-started" ] || return 0
    command=$(HOME=/dev/null jq -r '.prepareCommand // ""' "$run/project.json") || return 0
    [ -n "$command" ] || return 0
    : > "$run/prepare-started"
    [ ! -e "$run/stop" ] || return 0
    (cd "$run/copy" && exec sh -c "$command") > "$run/prepare-output" 2>&1 &
    child=$!
    note_machine_process "$run/prepare-command.pid" "$child" || :
    if ! wait "$child"; then
        result=failed
    fi
    rm -f -- "$run/prepare-command.pid"
    printf '%s\n' "$result" > "$run/prepare-status.next"
    mv -f "$run/prepare-status.next" "$run/prepare-status"
}

install_machine_client() {
    local state=$1 digest=$2 origin=$3 reply=$4 token result
    is_client_digest "$digest" || return 1
    [ ! -f "$state/client/$digest/launcher.sh" ] || return 0
    token=$(HOME=/dev/null jq -er '.start.token | select(test("^[A-Za-z0-9]{64}$"))' "$reply") || return 1
    mkdir -p "$state/client" || return 1
    result=$(fetch_files "$token" "$origin/hooks/journal/client-files" "$state/client" "$digest" "$state/client")
    [ -z "$result" ] && [ -f "$state/client/$digest/launcher.sh" ]
}

launch_machine_agent() (
    local state=$1 run=$2 digest=$3 values=$4 worker_pid=$5
    export JOURNAL_BUNDLE="$state/client/$digest" JOURNAL_SERVER_FOLDER="$state"
    export JOURNAL_PROJECT_ROOT="$run/copy" JOURNAL_PARENT_PID="$worker_pid" JOURNAL_MACHINE_RUN="$run"
    # The name the user gave this machine, as its worker read it.
    export JOURNAL_TLS_PIN JOURNAL_MACHINE_NAME="${name:-}"
    set -- sh "$JOURNAL_BUNDLE/launcher.sh" machine-agent
    if command -v caffeinate > /dev/null 2>&1; then
        set -- caffeinate -i "$@"
    elif command -v systemd-inhibit > /dev/null 2>&1 && systemd-inhibit --list > /dev/null 2>&1; then
        set -- --what=idle:sleep --mode=block --who=Journal "$@"
        # Without this a system may ask for a password to keep itself awake.
        ! systemd-inhibit --help 2> /dev/null | grep -q -- --no-ask-password || set -- --no-ask-password "$@"
        set -- systemd-inhibit "$@"
    fi
    if command -v setsid > /dev/null 2>&1; then
        printf '%s' "$values" | setsid "$@" >> "$run/launcher.log" 2>&1 &
    else
        set -m
        printf '%s' "$values" | "$@" >> "$run/launcher.log" 2>&1 &
    fi
)

# The id of each of our live launchers, or each stop the Journal still needs to acknowledge.
machine_run_ids() {
    local folder=$1 kind=$2 run session
    for run in "$folder/runs/"*; do
        [ -d "$run" ] || continue
        session=${run##*/}
        case "$session" in *[!0-9a-z]*) continue ;; esac
        [ "${#session}" -eq 26 ] || continue

        if machine_process_pid "$run/launcher.pid" > /dev/null; then
            [ "$kind" != running ] || printf '%s\n' "$session"
        elif [ "$kind" = stopped ] && [ ! -e "$run/stop-received" ] &&
            ! machine_process_pid "$run/preparing/process" > /dev/null; then
            if [ -e "$run/stop" ] || [ -e "$run/started" ]; then
                printf '%s\n' "$session"
            fi
        fi
    done | HOME=/dev/null jq -Rsc '[split("\n")[] | select(length > 0)][:100]'
}

stop_machine_run() {
    local run=$1
    mkdir -p "$run" && : > "$run/stop"
    signal_machine_process "$run/prepare-command.pid" TERM || :
    signal_machine_process "$run/launcher.pid" TERM || :
}

apply_machine_stops() {
    local state=$1 file=$2 session
    HOME=/dev/null jq -r '.stops[]? | select(test("^[0-9a-z]{26}$"))' "$file" | while IFS= read -r session; do
        stop_machine_run "$state/runs/$session"
    done
    HOME=/dev/null jq -r '.stopped[]? | select(test("^[0-9a-z]{26}$"))' "$file" | while IFS= read -r session; do
        [ ! -d "$state/runs/$session" ] || : > "$state/runs/$session/stop-received"
    done
}

machine_preparations() {
    local state=$1 run session result
    for run in "$state/runs/"*; do
        [ -d "$run" ] && [ -f "$run/prepare-status" ] && [ ! -e "$run/prepare-received" ] || continue
        session=${run##*/}
        case "$session" in *[!0-9a-z]*) continue ;; esac
        [ "${#session}" -eq 26 ] || continue
        result=$(cat "$run/prepare-status")
        tail -c 4096 "$run/prepare-output" |
            HOME=/dev/null jq -Rsc --arg id "$session" --arg result "$result" '{runId: $id, result: $result, output: .}'
    done | HOME=/dev/null jq -sc '.[0:20]'
}
