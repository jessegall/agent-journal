#!/bin/sh
# Asks a journal for the work of agents in one folder of this machine, runs each piece locked into that folder, and sends
# back what it printed and how it ended. Lives until the journal refuses the folder's key.
#   work.sh <folder> <journal address> <image>, with the key of the agents as the first line of its input
set -u

OUTPUT_BYTES_LIMIT=262144
KEPT_BYTES_LIMIT=52428800
RUN_SECONDS_LIMIT=600

main() {
    local folder=$1 origin=$2 image=$3 key work delay=2 status
    read -r key
    # shellcheck disable=SC1091
    . "$(dirname "$0")/../lib/run-locked.sh"
    if [ -e "$folder" ] || [ -L "$folder" ]; then
        is_lockable_folder "$folder" || exit 1
    fi
    umask 077
    work=$(mktemp -d) || exit 1
    # shellcheck disable=SC2064
    trap "end_locked_commands '$(quote_text "$folder")'; rm -rf -- '$work'" EXIT
    trap 'exit 143' TERM INT
    end_locked_commands "$folder"
    while :; do
        status=$(post_with_key "$key" "$origin/folder-work/next" '' "$work/next.json")
        case "$status" in
            200) run_work "$folder" "$origin" "$image" "$key" "$work"; delay=2; continue ;;
            204) delay=2 ;;
            401 | 403 | 404) exit 0 ;;
            *) delay=$(longer_delay "$delay") ;;
        esac
        sleep "$delay"
    done
}

# A quote in the text cannot end the quoted text it is put in.
quote_text() {
    printf '%s\n' "$1" | sed "s/'/'\\\\''/g"
}

# Runs one piece of work; the folder is looked at again, as a link may have taken its place since.
run_work() {
    local folder=$1 origin=$2 image=$3 key=$4 work=$5 id command pid code
    id=$(jq -r '.id' "$work/next.json")
    case "$id" in '' | *[!0-9A-Za-z]*) return 0 ;; esac
    command=$(jq -r '.command' "$work/next.json")
    jq -j '.input // ""' "$work/next.json" | base64 -d > "$work/input" || return 0
    if ! is_lockable_folder "$folder"; then
        post_with_key "$key" "$origin/folder-work/$id/end" '{"exitCode":127,"folderMissing":true}' \
            /dev/null 'application/json' > /dev/null
        return 0
    fi
    run_locked "$folder" "$image" "journal-work-$id" "$command" "$work/input" > "$work/output" 2>&1 &
    pid=$!
    send_output_while_running "$origin" "$id" "$key" "$pid" "$work"
    wait "$pid"
    code=$?
    post_output "$origin" "$id" "$key" "$work" > /dev/null
    post_with_key "$key" "$origin/folder-work/$id/end" "{\"exitCode\":$code}" /dev/null 'application/json' > /dev/null
}

# Sends the output every second, which also says that the machine is there, and ends a command that the journal
# stopped, that ran too long by the clock, also while the machine slept, or that printed too much.
send_output_while_running() {
    local origin=$1 id=$2 key=$3 pid=$4 work=$5 container started
    container=journal-work-$id
    started=$(date +%s)
    while kill -0 "$pid" 2> /dev/null; do
        case "$(post_output "$origin" "$id" "$key" "$work")" in
            401 | 403 | 404 | 410) docker kill "$container" > /dev/null 2>&1 ;;
        esac
        if [ $(( $(date +%s) - started )) -gt "$RUN_SECONDS_LIMIT" ] ||
            [ "$(wc -c < "$work/output")" -gt "$KEPT_BYTES_LIMIT" ]; then
            docker kill "$container" > /dev/null 2>&1
        fi
        sleep 1
    done
}

post_output() {
    tail -c "$OUTPUT_BYTES_LIMIT" "$4/output" > "$4/output.end" || return 0
    post_with_key "$3" "$1/folder-work/$2/output" "@$4/output.end" /dev/null 'application/octet-stream'
}

# Prints the status of the answer. The key reaches curl on its standard input, so no list of programs shows it; -q skips
# every .curlrc, and no redirect is followed.
post_with_key() {
    printf 'header = "Authorization: Bearer %s"\n' "$1" | curl -q --config - --silent --max-time 20 --connect-timeout 5 \
        --max-redirs 0 --header "Content-Type: ${5:-text/plain}" --data-binary "$3" --output "$4" \
        --write-out '%{http_code}' "$2" 2> /dev/null || printf '000'
}

longer_delay() {
    local next=$(( $1 * 2 ))
    [ "$next" -le 30 ] || next=30
    printf '%s\n' "$next"
}

main "$@"
