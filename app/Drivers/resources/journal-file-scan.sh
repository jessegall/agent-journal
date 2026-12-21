#!/bin/sh
# Finds the files that changed in an agent's working folder since its last scan and reports them to the journal.
#   journal-file-scan <folder> <first-scan cutoff in epoch seconds> [<id of the tool call>]   (JOURNAL_TOKEN in the environment)
set -eu

# A scan sends at most this many changed files at once and the rest in further batches; a larger file keeps no text.
CHANGES_PER_BATCH=32
FILE_BYTES_MOST=1048576
LOCK_SECONDS=120
SKIPPED_FOLDERS='node_modules vendor dist venv __pycache__'

main() {
    local folder cutoff state
    folder=$1
    cutoff=${2:-0}
    CALL=${3:-}
    state=$(find_state_folder "$folder")
    mkdir -p "$state/text"
    acquire_lock "$state" || return 0
    # shellcheck disable=SC2064
    trap "release_lock '$state'" EXIT
    scan_until_settled "$folder" "$state" "$cutoff"
}

# The scan's state for a folder lives beside the agent's home, never inside the folder it watches.
find_state_folder() {
    local key
    key=$(printf '%s' "$1" | cksum | cut -d ' ' -f 1)
    printf '%s/.journal-scan/%s\n' "$HOME" "$key"
}

# One scan runs at a time; a second asks the running one to go round again. A lock older than its limit is stale.
acquire_lock() {
    local age
    if mkdir "$1/lock" 2> /dev/null; then
        return 0
    fi
    age=$(( $(date +%s) - $(stat -c %Y "$1/lock" 2> /dev/null || echo 0) ))
    if [ "$age" -gt "$LOCK_SECONDS" ]; then
        rmdir "$1/lock" 2> /dev/null || true
        mkdir "$1/lock" 2> /dev/null && return 0
    fi
    touch "$1/again"
    return 1
}

release_lock() {
    rmdir "$1/lock" 2> /dev/null || true
}

# Scans, reports, and scans again while another line asked for a scan meanwhile.
scan_until_settled() {
    local folder state cutoff
    folder=$1
    state=$2
    cutoff=$3
    while :; do
        rm -f "$state/again"
        scan_once "$folder" "$state" "$cutoff"
        [ -e "$state/again" ] || return 0
    done
}

# Reports every change in batches; the starting point moves on only once the journal has them all, so none is lost.
scan_once() {
    local folder state cutoff
    folder=$1
    state=$2
    cutoff=$3
    list_fingerprints "$folder" "$state" > "$state/current"
    list_changed_paths "$state" "$cutoff" > "$state/changed"
    send_in_batches "$folder" "$state" || return 0
    keep_unseen_texts "$folder" "$state"
    mv "$state/current" "$state/previous"
}

# Sends the changed paths a batch at a time; a batch the journal did not take stops the scan until the next one.
send_in_batches() {
    local folder state batch
    folder=$1
    state=$2
    rm -f "$state"/batch-*
    split -l "$CHANGES_PER_BATCH" "$state/changed" "$state/batch-"
    for batch in "$state"/batch-*; do
        [ -e "$batch" ] || continue
        send_changes "$folder" "$state" "$batch" || return 1
        keep_texts "$folder" "$state" "$batch"
        rm -f "$batch"
    done
}

# Each file's size, modified time and path, tab separated; hidden and generated folders are skipped, and what could
# not be read is named on the scan's error output.
list_fingerprints() {
    local prune name
    prune=""
    for name in $SKIPPED_FOLDERS; do
        prune="$prune -o -name $name"
    done
    # shellcheck disable=SC2086
    (cd "$1" && find . \( -name '.?*' $prune \) -prune -o -type f -printf '%s\t%T@\t%P\n' 2> "$2/unlisted") \
        | sort -t "$(printf '\t')" -k 3
    notify_unlisted "$2/unlisted"
}

# Says which folders and files the scan could not list, so a change there is known to be missing.
notify_unlisted() {
    [ -s "$1" ] || return 0
    printf 'journal-file-scan: could not list, so their changes are not reported:\n' >&2
    cat "$1" >&2
}

# The paths whose fingerprint differs from the last scan's; a first scan counts what was modified at the cutoff or later.
list_changed_paths() {
    local state cutoff
    state=$1
    cutoff=$2
    if [ -f "$state/previous" ]; then
        diff_fingerprints "$state/previous" "$state/current"
    else
        list_paths_since "$cutoff" < "$state/current"
    fi
}

# The paths of the fingerprints read from standard input whose file was modified at the cutoff or later.
list_paths_since() {
    local size modified path tab
    tab=$(printf '\t')
    while IFS=$tab read -r size modified path; do
        [ "${modified%%.*}" -lt "$1" ] || printf '%s\n' "$path"
    done
}

# The paths whose line stands in only one of the two fingerprint lists: new, changed or gone.
diff_fingerprints() {
    sort "$1" "$2" | uniq -u | cut -f 3- | sort -u
}

# Builds the report of the batch's changed paths against the texts kept so far and posts it to the journal.
send_changes() {
    local folder state batch path report
    folder=$1
    state=$2
    batch=$3
    report="$state/report.jsonl"
    : > "$report"
    while IFS= read -r path; do
        [ -n "$path" ] && describe_change "$folder" "$state" "$path" >> "$report"
    done < "$batch"
    [ -s "$report" ] || return 0
    jq -s --arg folder "$folder" --arg call "$CALL" \
        '{folder: $folder, changes: .} + if $call == "" then {} else {call: $call} end' "$report" > "$state/report.json"
    post_report "$state/report.json"
}

# One change as a JSON line: what happened to the file, its counted lines and its entries, from the text it had before.
describe_change() {
    local folder state path before after type
    folder=$1
    state=$2
    path=$3
    before="$state/text/$path"
    after="$folder/$path"
    type=$(change_type "$before" "$after")
    [ -n "$type" ] || return 0
    diff_entries "$before" "$after" | jq -s -c --arg path "$path" --arg type "$type" \
        '{path: $path, type: $type, added: map(select(.type == "add")) | length,
          removed: map(select(.type == "del")) | length, entries: .[:600]}'
}

change_type() {
    if [ -f "$2" ] && [ -f "$1" ]; then
        cmp -s "$1" "$2" && return 0
        printf 'update\n'
    elif [ -f "$2" ]; then
        printf 'create\n'
    elif [ -f "$1" ]; then
        printf 'delete\n'
    fi
}

# The changed lines with three lines of context, each a JSON object; a binary or too large file has none.
diff_entries() {
    local before after
    before=$1
    after=$2
    [ -f "$before" ] || before=/dev/null
    [ -f "$after" ] || after=/dev/null
    is_text "$before" && is_text "$after" || return 0
    diff -U 3 "$before" "$after" | tail -n +3 | grep -v '^@@' | grep -v '^\\' | cut -c 1-400 \
        | jq -R -c '{type: (if startswith("+") then "add" elif startswith("-") then "del" else "context" end), text: .[1:]}'
}

is_text() {
    [ "$1" = /dev/null ] && return 0
    [ "$(stat -c %s "$1")" -le "$FILE_BYTES_MOST" ] && grep -Iq . "$1" 2> /dev/null || [ ! -s "$1" ]
}

# Keeps a file's text for its next comparison; a gone, binary or too large file keeps none.
keep_text() {
    local source target
    source="$1/$3"
    target="$2/text/$3"
    if [ -f "$source" ] && is_text "$source"; then
        mkdir -p "$(dirname "$target")"
        cp "$source" "$target"
    else
        rm -f "$target"
    fi
}

# Keeps the texts of every path the batch names, once the journal has them.
keep_texts() {
    local path
    while IFS= read -r path; do
        [ -n "$path" ] && keep_text "$1" "$2" "$path"
    done < "$3"
}

# The first time a file is seen it keeps its text, so a later change counts against what it had.
keep_unseen_texts() {
    local path
    cut -f 3 "$2/current" | while IFS= read -r path; do
        [ -e "$2/text/$path" ] || keep_text "$1" "$2" "$path"
    done
}

# Posts the report and fails unless the journal took it. The address comes from the image's origin file; the token
# reaches curl on its standard input.
post_report() {
    local origin
    origin=$(head -n 1 "${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}") || return 1
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" \
        | curl -q -sS --fail -o /dev/null --max-time 30 -K - -H 'Content-Type: application/json' \
            --data-binary "@$1" "$origin/file-changes"
}

main "$@"
