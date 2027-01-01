#!/bin/sh
set -eu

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
    local machine=$1 worker=$2 folder=$3 drivers disk running stopped limit preparations wants=false
    drivers=$(installed_drivers | HOME=/dev/null jq -Rsc 'split("\n") | map(select(length > 0))')
    disk=$(free_disk "$folder")
    running=$(machine_run_ids "$state" running)
    stopped=$(machine_run_ids "$state" stopped)
    preparations=$(machine_preparations "$state")
    limit=$(cat "$state/limit" 2> /dev/null) || limit=''
    if [ -f "$state/update-requested" ] || [ "$(cat "$state/update-answer" 2> /dev/null)" = always ]; then
        wants=true
    fi
    set -- $(machine_memory values)
    HOME=/dev/null jq -nc --arg machine "$machine" --arg workerId "$worker" --argjson drivers "$drivers" --arg started "$started" \
        --argjson memory "$(( ${1:-0} / 1048576 ))" --argjson free "$(( ${2:-0} / 1048576 ))" \
        --argjson running "$running" --argjson stopped "$stopped" --arg limit "$limit" --arg workerDigest "$worker_digest" \
        --argjson wantsUpdate "$wants" --argjson preparations "$preparations" \
        --argjson disk "$disk" '{machine: $machine,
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
    remove_unowned_lock "$lock"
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
    HOME=/dev/null jq -ce --arg checked "$(date +%s)" --arg current "$worker_digest" --arg update @NEW_VERSION@ --arg empty @NO_AGENTS@ '{
        name, label: .label, status, agents: (.agents // []),
        active: (.room.agents // 0), limit: (.room.agentsAtOnce // 1),
        memory: (.room.freeMemoryMegabytes // 0), waiting: (.room.waitingProcesses // 0),
        projects: ([.agents[]?.project | select(. != null)] | unique | length), settings: (.settings // ""),
        empty: (if ((.agents // []) | length) == 0 then $empty else "" end),
        update: (if (.workerUpdate.digest // $current) != $current then $update else "" end),
        checked: ($checked | tonumber)
    }' "$file" > "$state/dashboard.next" && mv -f "$state/dashboard.next" "$state/dashboard.json"
}

publish_machine_offline() {
    local reason=$1 status=$2
    rm -f -- "$state/checked-at"
    HOME=/dev/null jq -c --arg name "$name" --arg reason "$reason" --arg status "$status" \
        '. + {name: (.name // $name), label: $reason, status: $status, offline: $reason}' \
        "$state/dashboard.json" > "$state/dashboard.next" &&
        mv -f "$state/dashboard.next" "$state/dashboard.json"
}

# A run whose move ended takes turns again. An online answer lists every run that still moves or stops.
resume_unmoved_runs() {
    local marker folder
    for marker in "$state/runs/"*/snapshot-requested; do
        [ -f "$marker" ] || continue
        folder=${marker%/*}
        HOME=/dev/null jq -e --arg run "${folder##*/}" '.status == "online" and ((.snapshotRuns + .stops) | index($run) | not)' \
            "$reply_file" > /dev/null || continue
        rm -f -- "$marker" "$folder/move-snapshot-sent" "$folder/move-snapshot-at"
    done
}

serve_machine_reply() {
    local limit pending run
    while IFS= read -r run; do
        case "$run" in '' | *[!0-9a-z]*) continue ;; esac
        [ "${#run}" -ne 26 ] || stop_machine_run "$state/runs/$run"
    done 2> /dev/null < "$state/window-stops" || :
    apply_machine_stops "$state" "$reply_file"
    HOME=/dev/null jq -r '.snapshotRuns[]? | select(test("^[0-9a-z]{26}$"))' "$reply_file" | while IFS= read -r run; do
        [ ! -d "$state/runs/$run" ] || : > "$state/runs/$run/snapshot-requested"
    done
    resume_unmoved_runs
    HOME=/dev/null jq -r '.prepared[]? | select(test("^[0-9a-z]{26}$"))' "$reply_file" | while IFS= read -r run; do
        [ ! -d "$state/runs/$run" ] || : > "$state/runs/$run/prepare-received"
    done
    publish_machine_status "$reply_file" || return 1
    if [ "$(HOME=/dev/null jq -r '.status' "$reply_file")" = online ]; then
        date +%s > "$state/checked-at.next" && mv -f "$state/checked-at.next" "$state/checked-at"
        start_on_machine "$reply_file" "$state" "$address" || :
    else
        rm -f -- "$state/checked-at"
    fi
    limit=$(HOME=/dev/null jq -r '.room.agentsAtOnce // ""' "$reply_file")
    pending=$(cat "$state/limit" 2> /dev/null) || pending=''
    [ -z "$pending" ] || [ "$pending" != "$limit" ] || rm -f -- "$state/limit"
}

replace_machine_worker() {
    local offer=$1 expected received replacement
    expected=$(HOME=/dev/null jq -er '.workerUpdate.digest | strings | select(test("^[a-f0-9]{64}$"))' "$offer") || return 1
    [ "$expected" != "$worker_digest" ] || return 1
    replacement="$folder/connect-worker.sh.next"
    HOME=/dev/null jq -erj '.workerUpdate.script | strings' "$offer" > "$replacement" || return 1
    received=$(sha256_of < "$replacement") || return 1
    [ "$expected" = "$received" ] && mv -f "$replacement" "$folder/connect-worker.sh" || return 1
    rm -f -- "$state/update-requested" "$reply_file"
    exec sh "$folder/connect-worker.sh" "$file" "$mode" "$window" --resume
}

main() {
    local file=$1 mode=${2:-} window=${3:-} machine worker body
    local folder=${file%/*}
    local key address code status name offline last_status='' started='' state="$folder/state"
    local worker_lock="$folder/worker" worker_digest
    umask 077
    # The installer brought the programs this machine lacked; the agents it starts find them too.
    PATH="$folder/bin:$PATH:$HOME/.local/bin:$HOME/.claude/local:$HOME/.bun/bin:$HOME/.npm-global/bin:/opt/homebrew/bin:/usr/local/bin"
    export PATH
    worker_digest=$(sha256_of < "$0")
    place_machine_window "$folder" "$worker_digest" || [ "$mode" != --files ] || return 1
    [ "$mode" != --files ] || return 0

    key=$(HOME=/dev/null jq -er '.key | select(test("^[a-f0-9]{64}$"))' "$file")
    address=$(HOME=/dev/null jq -er '.address | strings' "$file")
    name=$(HOME=/dev/null jq -r '.name // ""' "$file")
    offline=$(printf '%s%s%s' "$name" "${name:+ · }" @OFFLINE@)
    JOURNAL_TLS_PIN=$(HOME=/dev/null jq -r '.pin // ""' "$file")
    machine=$(HOME=/dev/null jq -er '.id | strings' "$file")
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
        code=$(report "$body") || code=000
        case "$code" in
            200)
                status=$(HOME=/dev/null jq -er '[([.name, .label] | join(" · ")), (.agents[]? | [.name, .status] | join(" · "))] | join("\n")' \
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
        sleep 5 &
        wait "$!" || :
    done
    exit 0
}

main "$@"
