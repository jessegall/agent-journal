#!/bin/sh
# Sends this folder's files to the journal or gets the journal's, from the screens the journal shows: what differs is
# looked through there, asked about here, and moved by project-tools.sh.

# Compares the files in the direction and shows the transfer until it is over or left; one that is compared again starts
# as a new transfer.
move_files() {
    local origin=$1 key=$2 direction=$3 folder transfer
    folder=$(mktemp -d) || return 0
    while :; do
        run_behind_screen comparing "$folder" start "$direction" || break
        [ ! -f "$folder/fault" ] || { tell_transfer_fault "$folder/fault"; break; }
        transfer=$(cat "$folder/result")
        show_transfer "$origin" "$key" "$direction" "$transfer" "$folder" || break
    done
    rm -rf -- "$folder"
}

# Shows the transfer's screens. Ends with 0 to compare the files again, and with 1 when it was left.
show_transfer() {
    local origin=$1 key=$2 direction=$3 folder=$5 transfer=$4 address answer chosen refresher
    address=/terminal/menus/v1/transfers/$transfer
    fetch_screen "$origin" "$key" "$address" "$folder/screen.json" 20 || return 1
    while :; do
        cp "$folder/screen.json" "$folder/good.json"
        printf '{"read":0}\n' > "$folder/values.json"
        refresh_screen "$origin" "$key" "$folder" &
        refresher=$!
        answer=$(screen_run "$folder/screen.json" "$folder/values.json" < /dev/tty 2> /dev/tty) || answer=
        kill "$refresher" 2> /dev/null
        chosen=$(printf '%s\n' "$answer" | jq -r '.key // ""' 2> /dev/null)
        case "$chosen" in
            '') return 1 ;;
            again) return 0 ;;
            move)
                confirm_transfer "$direction" "$folder/good.json" || continue
                run_transfer "$direction" "$transfer" "$folder" || return 0
                fetch_screen "$origin" "$key" "$address" "$folder/screen.json" 20 || return 1
                ;;
            *)
                post_choice "$origin" "$key" "$address" transfer "$chosen" "$folder/good.json" "$folder/next.json" &&
                    jq --arg chosen "$chosen" '. + {focus: $chosen}' "$folder/next.json" > "$folder/screen.json"
                ;;
        esac
    done
}

# Asks on this machine before any file moves: the button's own words, this folder and the journal.
confirm_transfer() {
    local direction=$1 screen=$2 values status=0
    values=$(mktemp) || return 1
    jq --arg folder "$JOURNAL_PROJECT_ROOT" '{question: first(.sections[] | select(.type == "button") | .label), folder: $folder}' \
        "$screen" > "$values"
    screen_run "$JOURNAL_BUNDLE/transfer/confirm-$direction.json" "$values" < /dev/tty > /dev/null 2> /dev/tty || status=1
    rm -f -- "$values"
    return "$status"
}

# Moves the files behind a screen that says so. Ends with 1 when they did not move, after saying why, as the files then
# have to be compared again.
run_transfer() {
    local direction=$1 transfer=$2 folder=$3 history=
    [ "$(jq -r '.values.history // ""' "$folder/good.json")" != yes ] || history=--history
    run_behind_screen moving "$folder" "$direction" "$transfer" ${history:+"$history"} || return 0
    [ -f "$folder/fault" ] || return 0
    tell_transfer_fault "$folder/fault"
    return 1
}

# Runs a step of project-tools.sh in the background behind the screen of that name, which closes once it is done: what it
# printed stands in result, and why it failed in fault. Esc ends with 1 and lets the step go on.
run_behind_screen() {
    local screen=$1 folder=$2
    shift 2
    printf '{"running":"yes"}\n' > "$folder/step.json"
    rm -f -- "$folder/fault"
    (
        sh "$JOURNAL_BUNDLE/project-tools.sh" "$@" > "$folder/result" 2> "$folder/fault.new" ||
            mv "$folder/fault.new" "$folder/fault"
        printf '{"finished":"yes"}\n' > "$folder/step.new" && mv "$folder/step.new" "$folder/step.json"
    ) &
    while :; do
        screen_run "$JOURNAL_BUNDLE/transfer/$screen.json" "$folder/step.json" < /dev/tty > /dev/null 2> /dev/tty || return 1
        tell_finished "$folder/step.json" > /dev/null && return 0
    done
}

# Says why the files did not move, until Enter.
tell_transfer_fault() {
    local message
    message=$(tail -n 1 "$1" | sed 's/^journal: //')
    printf '\033[2J\033[H%s' "$(text_of transfer.failed message "${message:-$(text_of transfer.unmoved)}")" > /dev/tty
    read -r _ < /dev/tty
}
