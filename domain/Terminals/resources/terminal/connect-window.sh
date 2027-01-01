#!/bin/sh
# Shows the connected machine's state while its worker runs beside it.
set -eu

STATUS_REST_AFTER=60
STATUS_REST_SECONDS=5

show_changes() {
    local state=$1 last='' quiet=0 delay line text pending worker_running newline='
'
    while :; do
        worker_running=yes
        kill -0 "$worker_pid" 2> /dev/null || worker_running=no
        text=''
        pending=''
        while IFS= read -r line || [ -n "$line" ]; do
            if [ -z "$line" ]; then
                pending="$pending$newline"
            else
                text="$text$pending$line"
                pending=$newline
            fi
        done 2> /dev/null < "$state/status" || :

        if [ "$worker_running" = no ]; then
            if [ -n "$text" ] && [ "$text" != "$last" ]; then
                printf '%s\n' "$text"
            fi
            return 0
        fi

        if [ -n "$text" ] && [ "$text" != "$last" ]; then
            printf '%s\n\n%s\n' "$text" @STOP@
            last=$text
            quiet=0
        fi

        delay=1
        [ "$quiet" -lt "$STATUS_REST_AFTER" ] || delay=$STATUS_REST_SECONDS
        sleep "$delay"
        quiet=$((quiet + delay))
    done
}

claim_window() {
    local lock=$1 holder
    # A window that was cut off before it wrote its number there holds nothing.
    [ -s "$lock/pid" ] || find "$lock" -maxdepth 0 -mmin +1 -exec rm -rf {} + 2> /dev/null || :
    if mkdir "$lock" 2> /dev/null; then
        return 0
    fi
    holder=$(cat "$lock/pid" 2> /dev/null) || return 1
    case "$holder" in '' | 0 | 1 | *[!0-9]*) return 1 ;; esac
    kill -0 "$holder" 2> /dev/null && return 1
    rm -f -- "$lock/pid" "$lock/worker" && rmdir "$lock" && mkdir "$lock"
}

close_window() {
    if [ "$menu_ready" = yes ]; then
        release_window_worker
    elif [ -n "$worker_pid" ]; then
        kill -TERM "$worker_pid" 2> /dev/null || :
    fi
    rm -f -- "$window_lock/pid"
    rmdir "$window_lock"
    [ "$menu_ready" != yes ] || remove_work_folder
}

window_text() {
    HOME=/dev/null jq -r --arg key "$1" '.[$key] // ""' "$JOURNAL_BUNDLE/window.json"
}

start_worker() {
    local old
    old=$(machine_process_pid "$folder/worker/pid") || old=''
    if [ -n "$old" ]; then
        return 0
    fi
    rm -f -- "$state/background"
    (
        trap '' HUP
        export TMPDIR="$worker_temp"
        exec sh "$folder/connect-worker.sh" "$file" --window "$$"
    ) </dev/null >> "$state/worker.log" 2>&1 &
    printf '%s\n' "$!" > "$window_lock/worker"
}

release_window_worker() {
    local started current
    [ -s "$window_lock/worker" ] || return 0
    started=$(cat "$window_lock/worker")
    current=$(machine_process_pid "$folder/worker/pid") || current=''
    if [ ! -f "$state/background" ] && [ "$started" = "$current" ]; then
        kill -TERM "$current" 2> /dev/null || :
    fi
    rm -f -- "$window_lock/worker"
}

show_machine_window() {
    local status=0
    start_worker || return 1
    run_screen "$JOURNAL_BUNDLE/offline/machine-window.json" "$state/dashboard.json" || status=$?
    return "$status"
}

action_machine_open() {
    show_machine_window || :
    release_window_worker
    update_machine_home
    return 3
}

update_machine_home() {
    local worker summary
    worker=$(machine_process_pid "$folder/worker/pid") || worker=''
    if [ -n "$worker" ]; then
        summary=$(window_text running)
    else
        summary=$(window_text not_running)
    fi
    HOME=/dev/null jq --arg worker "$worker" --arg summary "$summary" '. + {worker: $worker, summary: $summary}' \
        "$state/dashboard.json.more" > "$state/dashboard.json.more.next" &&
        mv -f "$state/dashboard.json.more.next" "$state/dashboard.json.more"
}

show_machine_home() {
    local status=0
    update_machine_home
    run_screen "$JOURNAL_BUNDLE/offline/machine-home.json" "$state/dashboard.json" || status=$?
    return "$status"
}

confirm_machine_action() {
    local title=$1 accept=$2 consequence=$3 name
    name=$(HOME=/dev/null jq -r '.name // ""' "$state/dashboard.json")
    HOME=/dev/null jq -nc --arg name "$name" --arg title "$title" --arg accept "$accept" --arg consequence "$consequence" \
        --arg refuse "$(window_text cancel)" \
        '{name: $name, title: $title, accept: $accept, consequence: $consequence, refuse: $refuse}' \
        > "$TMPDIR/confirmation.json" || return 1
    run_screen "$JOURNAL_BUNDLE/offline/machine-confirmation.json" "$TMPDIR/confirmation.json"
}

action_machine_background_confirm() {
    confirm_machine_action "$(window_text background_title)" "$(window_text background)" \
        "$(window_text background_consequence)" || return 3
    : > "$state/background"
}

action_machine_stop_confirm() {
    confirm_machine_action "$(window_text stop_title)" "$(window_text stop)" \
        "$(window_text stop_consequence)" || return 3
    rm -f -- "$state/background"
    signal_machine_process "$folder/worker/pid" TERM || :
    return 0
}

# Asks how many agents may work here until the answer is a number from 1 to 100.
action_machine_limit() {
    local values="$TMPDIR/limit.json" limit
    HOME=/dev/null jq '{limit: (.limit // 1 | tostring)}' "$state/dashboard.json" > "$values" || return 3
    while run_screen "$JOURNAL_BUNDLE/offline/machine-limit.json" "$values"; do
        limit=$(HOME=/dev/null jq -r '.limit // ""' "$values.typed")
        if is_machine_limit "$limit"; then
            printf '%s\n' "$limit" > "$state/limit.next" && mv -f "$state/limit.next" "$state/limit"
            action_machine_retry
            return
        fi
        HOME=/dev/null jq -n --arg limit "$limit" --arg error "$(window_text limit_refused)" '{limit: $limit, limit_error: $error}' > "$values"
    done
    return 3
}

is_machine_limit() {
    case "$1" in '' | 0* | *[!0-9]*) return 1 ;; esac
    [ "${#1}" -le 3 ] && [ "$1" -le 100 ]
}

action_machine_agent() {
    local session name status
    session=$(action_value "$1" run)
    case "$session" in '' | *[!0-9a-z]*) return 3 ;; esac
    [ "${#session}" -eq 26 ] || return 3
    name=$(HOME=/dev/null jq -r --arg run "$session" '.agents[] | select(.runId == $run) | .name' "$state/dashboard.json")
    status=$(HOME=/dev/null jq -r --arg run "$session" '.agents[] | select(.runId == $run) | .status' "$state/dashboard.json")
    [ -n "$name" ] || return 3
    confirm_machine_action "$name" "$(window_text stop)" "$status · $(window_text stop_agent)" || return 3
    printf '%s\n' "$session" >> "$state/window-stops"
    action_machine_retry
}

action_machine_retry() {
    signal_machine_process "$folder/worker/pid" USR1 || :
    return 3
}

action_machine_updates() {
    run_screen "$JOURNAL_BUNDLE/offline/machine-updates.json" "$state/dashboard.json" || :
    return 3
}

action_keep_updates() {
    local answer
    answer=$(action_value "$1" answer)
    case "$answer" in install | always) ;;
        *) return 3 ;;
    esac
    printf '%s\n' "$answer" > "$state/update-answer"
    : > "$state/update-requested"
    signal_machine_process "$folder/worker/pid" USR1 || :
}

read_window_files() {
    [ -f "$JOURNAL_BUNDLE/lib/menu.sh" ] || return 1
    . "$JOURNAL_BUNDLE/lib/menu.sh"
    . "$JOURNAL_BUNDLE/lib/machine-process.sh"
    has_menu_terminal || return 1
    keep_work_folder
    [ -f "$state/window-stops" ] || : > "$state/window-stops"
    if [ ! -s "$state/dashboard.json" ]; then
        HOME=/dev/null jq --arg words "$(window_text offline_label)" '{name, label: $words, active: 0, limit: 1, agents: []}' \
            "$file" > "$state/dashboard.offline" && mv -f "$state/dashboard.offline" "$state/dashboard.json"
    fi
    cp "$JOURNAL_BUNDLE/window.json" "$state/dashboard.json.more"
    if [ "${TERM:-dumb}" = dumb ] || [ "${JOURNAL_PLAIN:-}" = yes ]; then
        HOME=/dev/null jq '. + {plain: "yes"}' "$state/dashboard.json.more" > "$state/dashboard.json.more.next" &&
            mv -f "$state/dashboard.json.more.next" "$state/dashboard.json.more"
    fi
}

main() {
    local file=$1 folder=${1%/*} worker_pid='' window_lock status=0 menu_ready=no
    local worker_temp=${TMPDIR:-/tmp} state="$folder/state"
    text=''
    window_lock="$folder/window"
    JOURNAL_BUNDLE="$folder/menu"
    umask 077
    PATH="$folder/bin:$PATH:$HOME/.local/bin:$HOME/.claude/local:$HOME/.bun/bin:$HOME/.npm-global/bin:/opt/homebrew/bin:/usr/local/bin"
    export PATH
    mkdir -p "$state"
    claim_window "$window_lock" || return 1
    trap close_window 0
    trap 'exit 0' INT TERM HUP
    printf '%s\n' "$$" > "$window_lock/pid"
    if read_window_files; then
        menu_ready=yes
    fi

    if [ "$menu_ready" = yes ]; then
        if [ "${2:-}" = --home ]; then
            show_machine_home || status=$?
        else
            show_machine_window || status=$?
        fi
    else
        rm -f -- "$state/status"
        sh "$folder/connect-worker.sh" "$file" --window "$$" &
        worker_pid=$!
        show_changes "$state"
        wait "$worker_pid" || status=$?
        worker_pid=''
    fi
    exit "$status"
}

main "$@"
