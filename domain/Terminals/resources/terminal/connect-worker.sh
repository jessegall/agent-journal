#!/bin/sh
set -eu

installed_drivers() {
    local provider executable
    while IFS=' ' read -r provider executable; do
        if command -v "$executable" >/dev/null 2>&1; then
            printf '%s\n' "$provider"
        fi
    done <<'DRIVERS'
@DRIVERS@
DRIVERS
}

free_disk() {
    local disk total used available
    df -Pk "$1" | tail -n 1 | {
        if IFS=' ' read -r disk total used available _; then
            printf '%s\n' "$((available / 1024))"
        else
            printf '0\n'
        fi
    }
}

reading() {
    local machine=$1 worker=$2 folder=$3 drivers disk running stopped limit preparations wants=false wait=false
    drivers=$(installed_drivers | jq -Rsc 'split("\n") | map(select(length > 0))')
    disk=$(free_disk "$folder")
    running=$(machine_run_ids "$state" running)
    stopped=$(machine_run_ids "$state" stopped)
    preparations=$(machine_preparations "$state")
    limit=$(cat "$state/limit" 2> /dev/null) || limit=''
    if [ -f "$state/update-requested" ] || [ "$(cat "$state/update-answer" 2> /dev/null)" = always ]; then
        wants=true
    fi
    [ "$mode" = --once ] || wait=$is_waiting
    set -- $(machine_memory values)
    jq -nc --arg machine "$machine" --arg workerId "$worker" --argjson drivers "$drivers" --arg started "$started" \
        --argjson memory "$(( ${1:-0} / 1048576 ))" --argjson free "$(( ${2:-0} / 1048576 ))" \
        --argjson running "$running" --argjson stopped "$stopped" --arg limit "$limit" --arg workerDigest "$worker_digest" \
        --argjson wantsUpdate "$wants" --argjson preparations "$preparations" \
        --argjson disk "$disk" --argjson wait "$wait" '{machine: $machine, wait: $wait,
            reading: ({workerId: $workerId, drivers: $drivers,
            memoryMegabytes: $memory, freeMemoryMegabytes: $free, freeDiskMegabytes: $disk,
            started: ([$started] | map(select(length > 0))), running: $running, stopped: $stopped,
            workerDigest: $workerDigest, wantsUpdate: $wantsUpdate, preparations: $preparations}
            + (if ($limit | test("^[0-9]{1,3}$")) then {agentsAtOnce: ($limit | tonumber)} else {} end))}'
}

report() {
    local body=$1
    send_signed "$key" --show-error --max-time 32 --header 'Content-Type: application/json' \
        --header 'Accept: application/json' --data-binary "$body" \
        --output "$reply_file" --write-out '%{http_code}' "$address/machines/next"
}

claim_worker() {
    local lock=$1
    if ! mkdir "$lock" 2> /dev/null; then
        [ -s "$lock/pid" ] || return 1
        machine_process_pid "$lock/pid" > /dev/null && return 1
        rm -f -- "$lock/pid" "$lock/id" && rmdir "$lock" && mkdir "$lock" || return 1
    fi
    note_machine_process "$lock/pid" "$$"
}

release_worker() {
    local run
    rm -f -- "$state/checked-at"
    for run in "$state/runs/"*; do
        [ -d "$run" ] || continue
        if [ -e "$run/started" ] || [ -d "$run/claim" ] || [ -d "$run/preparing" ]; then
            stop_machine_run "$run"
        fi
    done
    rm -f -- "$reply_file" "$worker_lock/pid" "$worker_lock/id"
    rmdir "$worker_lock"
}

publish_machine_status() {
    local file=$1
    jq -ce --arg checked "$(date +%s)" --arg current "$worker_digest" --arg update @NEW_VERSION@ --arg empty @NO_AGENTS@ '{
        name, label: .label, status, agents: (.agents // []),
        active: (.room.agents // 0), limit: (.room.agentsAtOnce // 1),
        memory: (.room.freeMemoryMegabytes // 0), waiting: (.room.waitingProcesses // 0),
        projects: ([.agents[]?.project | select(. != null)] | unique | length),
        empty: (if ((.agents // []) | length) == 0 then $empty else "" end),
        update: (if (.workerUpdate.digest // $current) != $current then $update else "" end),
        checked: ($checked | tonumber)
    }' "$file" > "$state/dashboard.next" && mv -f "$state/dashboard.next" "$state/dashboard.json"
}

publish_machine_offline() {
    local reason=$1 status=$2
    rm -f -- "$state/checked-at"
    jq -c --arg name "$name" --arg reason "$reason" --arg status "$status" \
        '. + {name: (.name // $name), label: $reason, status: $status, offline: $reason}' \
        "$state/dashboard.json" > "$state/dashboard.next" &&
        mv -f "$state/dashboard.next" "$state/dashboard.json"
}

serve_machine_reply() {
    local limit pending run
    while IFS= read -r run; do
        case "$run" in '' | *[!0-9a-z]*) continue ;; esac
        [ "${#run}" -ne 26 ] || stop_machine_run "$state/runs/$run"
    done 2> /dev/null < "$state/window-stops" || :
    apply_machine_stops "$state" "$reply_file"
    jq -r '.snapshotRuns[]? | select(test("^[0-9a-z]{26}$"))' "$reply_file" | while IFS= read -r run; do
        [ ! -d "$state/runs/$run" ] || : > "$state/runs/$run/snapshot-requested"
    done
    jq -r '.prepared[]? | select(test("^[0-9a-z]{26}$"))' "$reply_file" | while IFS= read -r run; do
        [ ! -d "$state/runs/$run" ] || : > "$state/runs/$run/prepare-received"
    done
    publish_machine_status "$reply_file" || return 1
    if [ "$(jq -r '.status' "$reply_file")" = online ]; then
        date +%s > "$state/checked-at.next" && mv -f "$state/checked-at.next" "$state/checked-at"
        start_on_machine "$reply_file" "$state" "$address" || :
    else
        rm -f -- "$state/checked-at"
    fi
    limit=$(jq -r '.room.agentsAtOnce // ""' "$reply_file")
    pending=$(cat "$state/limit" 2> /dev/null) || pending=''
    [ -z "$pending" ] || [ "$pending" != "$limit" ] || rm -f -- "$state/limit"
}

replace_machine_worker() {
    local offer=$1 expected received replacement
    expected=$(jq -er '.workerUpdate.digest | strings | select(test("^[a-f0-9]{64}$"))' "$offer") || return 1
    [ "$expected" != "$worker_digest" ] || return 1
    replacement="$folder/connect-worker.sh.next"
    jq -erj '.workerUpdate.script | strings' "$offer" > "$replacement" || return 1
    received=$(sha256_of < "$replacement") || return 1
    [ "$expected" = "$received" ] && mv -f "$replacement" "$folder/connect-worker.sh" || return 1
    rm -f -- "$state/update-requested" "$reply_file"
    exec sh "$folder/connect-worker.sh" "$file" "$mode" "$window" --resume
}

main() {
    local file=$1 mode=${2:-} window=${3:-} machine worker body
    local folder=${file%/*}
    local key address code status name offline last_status='' started='' state="$folder/state" asked_at
    local worker_lock="$folder/worker" worker_digest is_waiting=false
    umask 077
    # The installer brought the programs this machine lacked; the agents it starts find them too.
    PATH="$folder/bin:$PATH"
    export PATH

    key=$(jq -er '.key | select(test("^[a-f0-9]{64}$"))' "$file")
    address=$(jq -er '.address | strings' "$file")
    name=$(jq -r '.name // ""' "$file")
    offline=$(printf '%s%s%s' "$name" "${name:+ · }" @OFFLINE@)
    JOURNAL_TLS_PIN=$(jq -r '.pin // ""' "$file")
    machine=$(jq -er '.id | strings' "$file")
    worker_digest=$(sha256_of < "$0")
    mkdir -p "$state"
    if [ "${4:-}" = --resume ] && [ "$(machine_process_pid "$worker_lock/pid")" = "$$" ]; then
        worker=$(cat "$worker_lock/id")
    else
        claim_worker "$worker_lock" || return 1
        worker=$(head -c 16 /dev/urandom | od -An -tx1 | tr -d ' \n')
        printf '%s\n' "$worker" > "$worker_lock/id"
    fi
    [ -f "$state/dashboard.json" ] || printf '{}\n' > "$state/dashboard.json"
    printf '%s\n' "$address" > "$state/origin"
    reply_file=$(mktemp "${TMPDIR:-/tmp}/journal-machine.XXXXXX")
    trap release_worker 0
    trap 'exit 0' INT TERM
    trap '' HUP
    trap ':' USR1

    while [ "$mode" != --window ] || kill -0 "$window" 2> /dev/null || [ -f "$state/background" ]; do
        body=$(reading "$machine" "$worker" "$folder")
        asked_at=$(date +%s)
        code=$(report "$body") || code=000
        case "$code" in
            200)
                status=$(jq -er '[([.name, .label] | join(" · ")), (.agents[]? | [.name, .status] | join(" · "))] | join("\n")' \
                    "$reply_file") || status=$offline
                started=$(serve_machine_reply) || started=''
                replace_machine_worker "$reply_file" || : ;;
            401)
                printf '%s\n' @REFUSED@ > "$state/status"
                publish_machine_offline @REFUSED@ removed || :
                exit 1 ;;
            *)
                status=$offline
                publish_machine_offline @UNREACHABLE@ offline || : ;;
        esac
        if [ "$status" != "$last_status" ]; then
            printf '%s\n' "$status" > "$state/status.next"
            mv -f "$state/status.next" "$state/status"
            last_status=$status
        fi
        [ "$mode" != --once ] || exit 0
        # The first question is answered at once, so the window knows it is online; the next ones wait for work.
        if [ "$code" = 200 ] && [ "$is_waiting" = false ]; then
            is_waiting=true
            continue
        fi
        [ "$code" = 200 ] || is_waiting=false
        [ "$code" != 200 ] || [ "$(($(date +%s) - asked_at))" -lt 20 ] || continue
        sleep 10 &
        wait "$!" || :
    done
    exit 0
}

main "$@"
