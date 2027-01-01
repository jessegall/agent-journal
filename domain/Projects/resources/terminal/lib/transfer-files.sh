#!/bin/sh
# Sends this folder's files to the journal or gets the journal's, from the screens the journal shows: what differs is
# looked through there, asked about here, and moved by project-tools.sh.

# Compares the files in the direction and shows the transfer until it is over or left; one that is compared again starts
# as a new transfer.
move_files() {
    local origin=$1 key=$2 direction=$3 folder transfer
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 0
    while :; do
        run_behind_screen comparing "$folder" start "$direction" || break
        [ ! -f "$folder/fault" ] || { show_transfer_fault "$folder/fault"; break; }
        transfer=$(cat "$folder/result")
        show_transfer "$origin" "$key" "$direction" "$transfer" "$folder" || break
    done
    rm -rf -- "$folder"
}

# Shows the transfer's screens. Ends with 0 to compare the files again, and with 1 when it was left.
show_transfer() {
    local origin=$1 key=$2 refresher status=0 TRANSFER_DIRECTION=$3 TRANSFER_ID=$4 TRANSFER_FOLDER=$5 TRANSFER_ADDRESS
    TRANSFER_ADDRESS=/terminal/menus/v1/transfers/$4
    until fetch_screen "$origin" "$key" "$TRANSFER_ADDRESS" "$5/screen.json" 20; do
        show_offline || return 1
    done
    cp "$5/screen.json" "$5/good.json"
    printf '{"read":0}\n' > "$5/values.json"
    refresh_screen "$origin" "$key" "$5" &
    refresher=$!
    run_screen "$5/screen.json" "$5/values.json" || status=$?
    kill "$refresher" 2> /dev/null
    return "$status"
}

# Move on the transfer: asks on this machine, moves the files and shows the transfer as it is then.
action_run_transfer() {
    confirm_transfer "$TRANSFER_DIRECTION" || return 3
    run_transfer "$TRANSFER_DIRECTION" "$TRANSFER_ID" "$TRANSFER_FOLDER" || return 0
    fetch_screen "$JOURNAL_ORIGIN" "$JOURNAL_SCREEN_KEY" "$TRANSFER_ADDRESS" "$TRANSFER_FOLDER/screen.json" 20 || return 1
    return 3
}

# Asks on this machine before any file moves: this folder and what the move replaces, with keeping the files first.
confirm_transfer() {
    local direction=$1 values status=0
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    HOME=/dev/null jq -n --arg folder "$JOURNAL_PROJECT_ROOT" '{folder: $folder}' > "$values"
    run_screen "$JOURNAL_BUNDLE/transfer/confirm-$direction.json" "$values" > /dev/null || status=1
    rm -f -- "$values"
    return "$status"
}

# Moves the files behind a screen that says so. Ends with 1 when they did not move, after saying why, as the files then
# have to be compared again.
run_transfer() {
    local direction=$1 transfer=$2 folder=$3 history=
    [ "$(HOME=/dev/null jq -r '.values.history // ""' "$folder/screen.json")" != yes ] || history=--history
    run_behind_screen moving "$folder" "$direction" "$transfer" ${history:+"$history"} || return 0
    [ -f "$folder/fault" ] || return 0
    show_transfer_fault "$folder/fault"
    return 1
}

# Runs a step of project-tools.sh in the background behind the screen of that name, which closes once it is done: what it
# printed stands in result, and why it failed in fault. Esc stops the step and ends with 1 once it has ended, its
# cancellation written in cancelled, so nothing changes files after the screen closes.
run_behind_screen() {
    local screen=$1 folder=$2 worker
    shift 2
    HOME=/dev/null jq -n --argjson started "$(date +%s)" '{running: "yes", started: $started}' > "$folder/step.json"
    rm -f -- "$folder/fault" "$folder/cancelled"
    run_step_worker "$folder" "$@" &
    worker=$!
    while :; do
        if ! run_one_screen "$JOURNAL_BUNDLE/transfer/$screen.json" "$folder/step.json" < /dev/tty > /dev/null 2> /dev/tty; then
            stop_step_worker "$worker" "$folder"
            return 1
        fi
        is_work_finished "$folder/step.json" > /dev/null && return 0
    done
}

# The step itself: project-tools.sh with what it printed and why it failed kept, stopped with its tool when told to, also
# while the tool only just starts.
run_step_worker() {
    local folder=$1 tool is_stopped=no
    shift
    trap 'is_stopped=yes' TERM
    sh "$JOURNAL_BUNDLE/project-tools.sh" "$@" > "$folder/result" 2> "$folder/fault.new" &
    tool=$!
    trap 'stop_tool "$tool"' TERM
    [ "$is_stopped" = no ] || stop_tool "$tool"
    wait "$tool" || mv "$folder/fault.new" "$folder/fault"
    printf '{"finished":"yes"}\n' > "$folder/step.new" && mv "$folder/step.new" "$folder/step.json"
}

# Ends the step once its tool has ended.
stop_tool() {
    kill "$1" 2> /dev/null
    wait "$1" 2> /dev/null
    exit 143
}

# Stops the step behind the screen and waits until it has ended, saying so while it does.
stop_step_worker() {
    : > "$2/cancelled"
    show_line "$(print_text transfer.stopping)"
    kill "$1" 2> /dev/null
    wait "$1" 2> /dev/null || :
}

# Says why the files did not move, on the failure screen until Esc.
show_transfer_fault() {
    local message
    message=$(tail -n 1 "$1" | sed 's/^journal: //')
    show_failure "$(print_text transfer.failed_title)" "${message:-$(print_text transfer.unmoved)}"
}
