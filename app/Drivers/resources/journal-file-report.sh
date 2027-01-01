#!/bin/sh
# Reports what a shell line changed in the files it names, with their texts before and after (rust/file-edits). The
# folder holds the names, one a line, and the texts they had as 1, 2 and on, or all in the file before, as from head:
#   journal-file-report <folder of the kept texts> <id of the tool call> <working folder>
set -eu

. "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/signed-request.sh"

# A file with more bytes than this is reported by its name alone. The hook script keeps one byte more of it.
FILE_BYTES_MOST=1048576

# The most files one report holds, as many as rust/file-edits takes.
FILES_MOST=32

# How often a report is sent while the journal is away, such as for an update, and the seconds in between.
TRIES_MOST=24
REST_SECONDS=5

main() {
    local origin top report
    KEPT=$1
    umask 077
    trap 'rm -rf -- "${KEPT:?}"' EXIT
    # What an agent that ended in the middle of a line left here goes after a day.
    find "${KEPT%/*}" -mindepth 1 -maxdepth 1 -mmin +1440 -exec rm -rf -- {} +
    [ ! -f "$KEPT/before" ] || split_texts
    origin=$(read_origin) && top=$(print_top "$3") || return 0
    describe_changes "$top" > "$KEPT/files"
    [ -s "$KEPT/files" ] || return 0
    print_reports "$top" "$2" < "$KEPT/files" > "$KEPT/reports"
    while IFS= read -r report; do
        printf '%s\n' "$report" > "$KEPT/report"
        send_report "$origin" "$KEPT/report"
    done < "$KEPT/reports"
}

# Gives each text in the file before a file of its own, by its place among the names. The name stands on a line above
# each text and an empty line between two. Grep says at which byte, so a file that is no text comes out as it was.
split_texts() {
    local path place=0 found number='' start=0 offset header
    set --
    while IFS= read -r path; do
        set -- "$@" -e "==> $path <=="
    done < "$KEPT/names"
    LC_ALL=C grep -abxF "$@" "$KEPT/before" > "$KEPT/places" || return 0
    while IFS=: read -r offset header; do
        found=$(find_place "$header" "$place") || continue
        [ -z "$number" ] || cut_text "$number" "$start" "$((offset - 1 - start))"
        place=$found
        number=$found
        start=$((offset + $(count_bytes "$header") + 1))
    done < "$KEPT/places"
    [ -z "$number" ] || tail -c "+$((start + 1))" "$KEPT/before" > "$KEPT/$number"
}

# The place of the name in the line among the names behind a place, as head keeps their order; it fails for a line of a
# text that looks like one: find_place <line> <place>
find_place() {
    local path number=0
    while IFS= read -r path; do
        number=$((number + 1))
        [ "$number" -gt "$2" ] && [ "$1" = "==> $path <==" ] || continue
        printf '%s\n' "$number"
        return 0
    done < "$KEPT/names"
    return 1
}

count_bytes() {
    printf '%s' "$1" | wc -c
}

# cut_text <place> <byte it starts at> <bytes>
cut_text() {
    : > "$KEPT/$1"
    [ "$3" -le 0 ] || tail -c "+$(($2 + 1))" "$KEPT/before" | head -c "$3" > "$KEPT/$1"
}

# The reports of the changes, one a line, each with an id of its own: print_reports <top> <id of the tool call>
print_reports() {
    HOME=/dev/null jq -s -c --arg folder "$1" --arg call "$2" --argjson most "$FILES_MOST" '. as $files
        | range(0; length; $most) as $at
        | {id: (if $at == 0 then $call[:64] else "\($call[:56]).\($at)" end),
            folder: $folder, call: $call, files: $files[$at:$at + $most]}'
}

# The folder the paths are shown from: the project on the user's machine, and in a container the copy the agent works in,
# which is the nearest folder with a repository: print_top <working folder>
print_top() {
    local folder=${JOURNAL_PROJECT_ROOT:-$1}
    folder=$(cd "$folder" 2> /dev/null && pwd -P) || return 1
    while [ -z "${JOURNAL_PROJECT_ROOT:-}" ] && [ ! -e "$folder/.git" ]; do
        case "$folder" in /?*/?*) folder=${folder%/*} ;; *) return 1 ;; esac
    done
    printf '%s\n' "$folder"
}

# Each named file that is no longer what it was, as a line of JSON. A file outside the project, one reached through a
# link and one the project ignores, such as a file with keys, are left out: describe_changes <top>
describe_changes() {
    local path place number=0
    while IFS= read -r path; do
        number=$((number + 1))
        place=$(print_place "$path") || continue
        case "$place" in "$1"/*) ;; *) continue ;; esac
        ! is_ignored "$place" || continue
        describe_change "${place#"$1"/}" "$KEPT/$number" "$place"
    done < "$KEPT/names"
}

# The real path of a file whose folder is still there; it fails for a link: print_place <path>
print_place() {
    [ ! -L "$1" ] && [ -d "${1%/*}/" ] || return 1
    printf '%s/%s\n' "$(cd "${1%/*}/" && pwd -P)" "${1##*/}"
}

# Asks the repository the file is in, which may be a worktree in a folder the project itself ignores. Git only reads the
# lists of names here and starts nothing the settings of the folder name: is_ignored <path>
is_ignored() {
    git -c safe.directory='*' -c core.fsmonitor=false -C "${1%/*}/" check-ignore --quiet --no-index -- "$1" 2> /dev/null
}

# One file with its text before and after, and nothing for one that is the same: describe_change <name> <before> <after>
describe_change() {
    local before=$2 after=$3 type=update
    [ -f "$before" ] || { before=/dev/null && type=create; }
    [ -f "$after" ] || { [ "$type" = update ] && after=/dev/null && type=delete; } || return 0
    ! cmp -s "$before" "$after" || [ "$type" != update ] || return 0
    if ! is_shown "$before" || ! is_shown "$after"; then
        before=/dev/null
        after=/dev/null
    fi
    HOME=/dev/null jq -n -c --arg path "$1" --arg type "$type" --rawfile before "$before" --rawfile after "$after" \
        '{path: $path, type: $type, before: $before, after: $after}'
}

# Whether a file is text of a size that can be shown.
is_shown() {
    [ ! -s "$1" ] || { [ "$(wc -c < "$1")" -le "$FILE_BYTES_MOST" ] && grep -qI '' "$1"; }
}

# Sends the report until the journal answers. The journal takes one id only once: send_report <origin> <report>
send_report() {
    local tries=0
    while [ "$tries" -lt "$TRIES_MOST" ]; do
        case "$(ask_journal "$1" "$2")" in
            000 | 408 | 429 | 5??) ;;
            *) return 0 ;;
        esac
        tries=$((tries + 1))
        sleep "$REST_SECONDS"
    done
}

# Prints the status the journal gives, or 000 when it cannot be reached.
ask_journal() {
    send_signed "${JOURNAL_TOKEN:-}" --max-time 60 --header 'Content-Type: application/json' --data-binary "@$2" \
        --output /dev/null --write-out '%{http_code}' "$1/file-edits" || :
}

main "$@"
