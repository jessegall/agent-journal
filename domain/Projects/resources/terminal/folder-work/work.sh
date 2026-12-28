#!/bin/sh
# Asks a journal for the work of agents in one folder of this machine, runs each piece locked into that folder, and sends
# back what it printed and how it ended. Lives until the journal refuses the folder's key.
#   work.sh <folder> <journal address> <image>, with the key of the agents as the first line of its input
set -u

OUTPUT_BYTES_LIMIT=262144
KEPT_BYTES_LIMIT=52428800
RUN_SECONDS_LIMIT=600

main() {
    local folder=$1 origin=$2 image=$3 key work note delay=2 status
    read -r key
    # shellcheck disable=SC1091
    . "$(dirname "$0")/../lib/git-folders.sh"
    # shellcheck disable=SC1091
    . "$(dirname "$0")/../lib/plain-settings.sh"
    # shellcheck disable=SC1091
    . "$(dirname "$0")/../lib/run-locked.sh"
    # shellcheck disable=SC1091
    . "$(dirname "$0")/../lib/signed-request.sh"
    if [ -e "$folder" ] || [ -L "$folder" ]; then
        is_lockable_folder "$folder" || exit 1
    fi
    umask 077
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") && note=$(make_note "$folder $origin") || exit 1
    # shellcheck disable=SC2064
    trap "end_work '$(quote_text "$folder")' '$(quote_text "$origin")' '$(quote_text "$note")'; rm -rf -- '$work'" EXIT
    trap 'exit 143' TERM INT
    end_work "$folder" "$origin" "$note"
    while :; do
        status=$(post_with_key "$key" "$origin/folder-work/next" '' "$work/next.json")
        case "$status" in
            200) run_work "$folder" "$origin" "$image" "$key" "$work" "$note"; delay=2; continue ;;
            204) delay=2 ;;
            401 | 403 | 404) exit 0 ;;
            *) delay=$(longer_delay "$delay") ;;
        esac
        sleep "$delay"
    done
}

# The file with what is known of the repositories in the folder while a command runs. It outlives this script, so what a
# command that was cut off left behind is still seen.
make_note() {
    local notes
    notes=$(cd "$(dirname "$0")/../.." && pwd -P)/git-notes
    mkdir -p "$notes" && printf '%s/%s\n' "$notes" "$(printf '%s' "$1" | cksum | tr ' ' -)"
}

# Ends what still runs in the folder for this journal, and looks at the repositories it left:
#   end_work <folder> <journal address> <note>
end_work() {
    end_locked_commands "$1" "$2"
    [ ! -d "$1" ] || tame_git_folders "$1" "$3" > /dev/null
}

# A quote in the text cannot end the quoted text it is put in.
quote_text() {
    printf '%s\n' "$1" | sed "s/'/'\\\\''/g"
}

# Runs one piece of work; the folder is looked at again, as a link may have taken its place since.
run_work() {
    local folder=$1 origin=$2 image=$3 key=$4 work=$5 note=$6 id command pid code report is_tamed=false
    id=$(jq -r '.id' "$work/next.json")
    case "$id" in '' | *[!0-9A-Za-z]*) return 0 ;; esac
    command=$(jq -r '.command' "$work/next.json")
    jq -j '.input // ""' "$work/next.json" | base64 -d > "$work/input" || return 0
    if ! is_lockable_folder "$folder"; then
        post_with_key "$key" "$origin/folder-work/$id/end" '{"exitCode":127,"folderMissing":true}' \
            /dev/null 'application/json' > /dev/null
        return 0
    fi
    run_locked "$folder" "$origin" "$image" "journal-work-$id" "$command" "$work/input" "$note" > "$work/output" 2>&1 &
    pid=$!
    : > "$work/tamed"
    send_output_while_running "$origin" "$id" "$key" "$pid" "$work" "$folder" "$note"
    wait "$pid"
    code=$?
    tame_git_folders "$folder" "$note" >> "$work/tamed"
    [ ! -s "$work/tamed" ] || is_tamed=true
    post_output "$origin" "$id" "$key" "$work" > /dev/null
    report=$(jq -cn --argjson code "$code" --argjson isTamed "$is_tamed" '{exitCode: $code, isGitTamed: $isTamed}')
    post_with_key "$key" "$origin/folder-work/$id/end" "$report" \
        /dev/null 'application/json' > /dev/null
}

# Sends the output every second, which also says that the machine is there, looks at the repositories the index names by
# then, and ends a command that the journal stopped, that ran too long by the clock, also while the machine slept, or that
# printed too much.
send_output_while_running() {
    local origin=$1 id=$2 key=$3 pid=$4 work=$5 folder=$6 note=$7 container started
    container=journal-work-$id
    started=$(date +%s)
    while kill -0 "$pid" 2> /dev/null; do
        [ ! -f "$note.mounts" ] || tame_named_repositories "$folder" "$note" >> "$work/tamed"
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

# Prints the status of the answer.
post_with_key() {
    send_signed "$1" --max-time 20 --connect-timeout 5 --header "Content-Type: ${5:-text/plain}" \
        --data-binary "$3" --output "$4" --write-out '%{http_code}' "$2" 2> /dev/null || printf '000'
}

longer_delay() {
    local next=$(( $1 * 2 ))
    [ "$next" -le 30 ] || next=30
    printf '%s\n' "$next"
}

main "$@"
