#!/bin/sh
# Runs a named project command using the inputs from the terminal menu or a chat command.
set -eu
# shellcheck disable=SC1091
. "$JOURNAL_BUNDLE/lib/texts.sh"
. "$JOURNAL_BUNDLE/lib/private-paths.sh"
. "$JOURNAL_BUNDLE/lib/signed-request.sh"

fail() {
    printf 'journal: %s\n' "$1" >&2
    exit 2
}

# Makes the folder all temporary files stand in, which goes however the script ends.
make_work_folder() {
    WORK=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX")
    trap 'rm -rf -- "$WORK"' EXIT
    trap 'exit 143' HUP INT TERM
}

# Asks the journal something with the folder's key, which stands in no file, command line or log:
#   ask_journal <address, from the first slash> <what curl takes...>
ask_journal() {
    local address=$1
    shift
    send_signed "$(cat "$JOURNAL_SERVER_FOLDER/key")" --fail --show-error "$@" \
        "$(cat "$JOURNAL_SERVER_FOLDER/origin")$address"
}

# What the journal says of the transfer now.
read_transfer() {
    ask_journal "/projects/transfers/$1" || fail "$(print_text tools.journal_unreached)"
}

# Asks each second until the transfer is past the status, and prints what the journal says of it then:
#   wait_past <status> <transfer> <the most seconds> <what to say after those>
wait_past() {
    local status=$1 transfer=$2 left=$3 too_late=$4 response
    while [ "$left" -gt 0 ]; do
        response=$(read_transfer "$transfer") || exit 2
        case "$response" in
            "status=$status"*) left=$((left - 1)); sleep 1 ;;
            *) printf '%s\n' "$response"; return 0 ;;
        esac
    done
    fail "$too_late"
}

# Sends the folder's file list, not its files, and prints the transfer the journal compares them in.
start_transfer() {
    local direction=$1 response transfer
    case "$direction" in send|get) ;; *) fail "$(print_text tools.choose_send_get)" ;; esac
    list_project_files > "$WORK/list" || fail "$(print_text tools.files_not_listed)"
    response=$(ask_journal /projects/transfers --data-urlencode "direction=$direction" \
        --data-urlencode "list@$WORK/list") || fail "$(print_text tools.list_not_taken)"
    transfer=$(printf '%s\n' "$response" | sed -n 's/^transfer=//p')
    case "$transfer" in '' | *[!0-9A-Za-z]*) fail "$(print_text tools.transfer_not_started)" ;; esac
    printf '%s\n' "$transfer"
}

# Starts a transfer and prints what differs in both directions once the journal has looked.
preview_transfer() {
    local transfer response
    transfer=$(start_transfer "$1")
    response=$(wait_past previewing "$transfer" 120 "$(print_text tools.journal_still_listing_files)")
    case "$response" in 'status=failed'*) fail "$(print_text tools.journal_files_unlisted)" ;; esac
    printf 'transfer\t%s\n' "$transfer"
    printf '%s\n' "$response" | sed 1d
}

# Sends the chosen files of a transfer the journal previewed: the named paths, or else those chosen on the project page
# or by default, with the history only after --history; then waits until they arrived, in the project's files or, with
# --copy, in a separate copy.
send_files() {
    local transfer=$1 copy=0 history= preview list digest response
    shift
    while [ "$#" -gt 0 ]; do
        case "$1" in
            --copy) copy=1 ;;
            --history) history=$(pack_history) || refuse_history $? ;;
            *) break ;;
        esac
        shift
    done
    preview=$(read_transfer "$transfer")
    choose_paths "$preview" "$@" > "$WORK/paths"
    [ -s "$WORK/paths" ] || fail "$(print_text tools.nothing_send)"
    list=$(list_project_files) || fail "$(print_text tools.files_not_listed)"
    digest=$(printf '%s' "$list" | sha256_of)
    refuse_unlisted_paths "$WORK/paths" "$list"
    pack_files "$WORK/paths" "$WORK/archive"
    post_files "$transfer" "$digest" "$copy" "$history" > /dev/null || fail "$(print_text tools.files_not_taken)"
    response=$(wait_past sending "$transfer" 600 "$(print_text tools.journal_still_writing_files)")
    case "$response" in
        'status=completed'*) print_sent_message "$copy" ;;
        *) fail "$(print_text tools.sending_failed_journal_keeps)" ;;
    esac
}

# The paths named after the transfer, or else the ones chosen on the project page or by default.
choose_paths() {
    local preview=$1
    shift
    if [ "$#" -gt 0 ]; then
        printf '%s\n' "$@"
        return 0
    fi
    printf '%s\n' "$preview" | sed -n 's/^chosen	\([^	]*\).*/\1/p'
}

# The journal names the files to send, so each one that exists here must stand in this folder's own list: nothing outside
# the folder, and no private file, ever leaves it.
refuse_unlisted_paths() {
    local paths=$1 list=$2 listed path
    listed=$WORK/listed
    printf '%s\n' "$list" | grep "^file	" | cut -f6 > "$listed"
    while IFS= read -r path; do
        refuse_unsafe_path "$path"
        { [ -e "$JOURNAL_PROJECT_ROOT/$path" ] || [ -L "$JOURNAL_PROJECT_ROOT/$path" ]; } || continue
        grep -qxF -- "$path" "$listed" || fail "$(print_text tools.journal_asked_for_file path "$path")"
    done < "$paths"
}

# A path from the journal stays inside the folder, also through a linked folder, and away from Git's and the journal's own
# files.
refuse_unsafe_path() {
    local folder=$1
    case "/$1/" in
        //* | */../* | */./* | */.[gG][iI][tT]/* | */.[jJ][oO][uU][rR][nN][aA][lL]/*) refuse_path "$1" ;;
    esac
    while [ "$folder" != "${folder%/*}" ]; do
        folder=${folder%/*}
        [ ! -L "$JOURNAL_PROJECT_ROOT/$folder" ] || refuse_path "$1"
    done
}

refuse_path() {
    fail "$(print_text tools.path_outside path "$1")"
}

sha256_of() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum | cut -c1-64
    else
        shasum -a 256 | cut -c1-64
    fi
}

# An archive of the chosen files the machine still has; a deleted one is sent by its name alone. A Mac's tar leaves its
# own ._ files out only with COPYFILE_DISABLE.
pack_files() {
    local paths=$1 archive=$2 existing
    existing=$WORK/existing
    (cd "$JOURNAL_PROJECT_ROOT" && keep_existing_paths) < "$paths" > "$existing"
    if [ -s "$existing" ]; then
        env COPYFILE_DISABLE=1 tar -cf "$archive" -C "$JOURNAL_PROJECT_ROOT" -T "$existing"
    fi
}

# Sends the packed files, and the history when it goes along.
post_files() {
    local transfer=$1 digest=$2 copy=$3 history=$4
    set -- -F "digest=$digest" -F "copy=$copy" -F "paths=<$WORK/paths"
    [ -f "$WORK/archive" ] && set -- "$@" -F "files=@$WORK/archive"
    [ -n "$history" ] && set -- "$@" -F "history=@$history"
    ask_journal "/projects/transfers/$transfer/files" "$@"
}

# A git bundle of the folder's whole history after showing its branches, commits, size and digest; refused with 1 when
# any commit holds a driver's private file or the .journal folder, also one deleted later, and with 2 when Git cannot
# read it.
pack_history() {
    local bundle names
    names=$(git -C "$JOURNAL_PROJECT_ROOT" log --all --format= --name-only) || return 2
    if hold_private_path "$names" "$(cat "$JOURNAL_BUNDLE/private-files")"; then
        return 1
    fi
    bundle=$WORK/history
    git -C "$JOURNAL_PROJECT_ROOT" bundle create -q "$bundle" --all > /dev/null 2>&1 || return 1
    {
        print_text tools.history_heading
        git -C "$JOURNAL_PROJECT_ROOT" bundle list-heads "$bundle"
        print_text tools.history_summary commits "$(git -C "$JOURNAL_PROJECT_ROOT" rev-list --count --all)" \
            bytes "$(wc -c < "$bundle" | tr -d ' ')" digest "$(sha256_of < "$bundle")"
    } >&2
    printf '%s' "$bundle"
}

# The project's files for a transfer, without the drivers' private files the bundle lists.
list_project_files() {
    env FOLDER="$JOURNAL_PROJECT_ROOT" PRIVATE_FILES="$(cat "$JOURNAL_BUNDLE/private-files")" sh "$JOURNAL_BUNDLE/host/file-list.sh"
}

# Stops the send, saying why the history is not sent: a private file in it, or a history Git could not read.
refuse_history() {
    case "$1" in
        1) fail "$(print_text tools.history_holds_private_file)" ;;
        *) fail "$(print_text tools.history_not_read)" ;;
    esac
}

print_sent_message() {
    case "$1" in
        1) print_text tools.sent_copy ;;
        *) print_text tools.sent ;;
    esac
}

# Gets the chosen files of a transfer the journal previewed: the named paths, or else every change that only the journal
# made to a tracked file. A replaced file is kept outside the project first; one edited here since the preview is named.
fetch_files() {
    local transfer=$1 preview list digest response keep
    shift
    preview=$(read_transfer "$transfer")
    choose_paths "$preview" "$@" > "$WORK/paths"
    [ -s "$WORK/paths" ] || fail "$(print_text tools.nothing_get)"
    list=$(list_project_files) || fail "$(print_text tools.files_not_listed)"
    digest=$(printf '%s' "$list" | sha256_of)
    ask_journal "/projects/transfers/$transfer/files" -F "digest=$digest" -F "paths=<$WORK/paths" > /dev/null ||
        fail "$(print_text tools.choice_not_taken)"
    response=$(wait_past sending "$transfer" 300 "$(print_text tools.journal_still_packing_files)")
    case "$response" in 'status=ready'*) ;; *) fail "$(print_text tools.files_not_packed)" ;; esac
    keep="$JOURNAL_SERVER_FOLDER/kept/$transfer"
    ask_journal "/projects/transfers/$transfer/files" -o "$WORK/archive" ||
        fail "$(print_text tools.files_not_downloaded)"
    replace_files "$response" "$WORK/archive" "$keep"
    ask_journal "/projects/transfers/$transfer/done" -F "left=<$keep/left" > /dev/null ||
        fail "$(print_text tools.arrival_not_told)"
    [ -s "$keep/left" ] && fail "$(print_text tools.not_done_changed folder "$keep")"
    print_text tools.done folder "$keep"
}

# Places each expected file: one edited here since the preview is left alone; any other is kept first, then replaced
# from the archive or deleted when the journal no longer has it. Each placed path is logged, so a second run goes on. A
# stop waits for the file in hand, so none is left half replaced and none changes after it.
replace_files() {
    local response=$1 archive=$2 keep=$3 entry_type path expected current list is_stopped=no
    list=$(list_project_files) || fail "$(print_text tools.files_not_listed)"
    mkdir -p "$keep"
    touch "$keep/log"
    : > "$keep/left"
    printf '%s\n' "$response" > "$keep/expected"
    trap 'is_stopped=yes' TERM
    while [ "$is_stopped" = no ] && IFS='	' read -r entry_type path expected; do
        [ "$entry_type" = expect ] || continue
        grep -qxF -- "$path" "$keep/log" && continue
        refuse_unsafe_path "$path"
        current=$(find_file_identity "$list" "$path")
        if [ "$current" != "$expected" ]; then
            print_text tools.left_alone path "$path"
            printf '%s\n' "$path" >> "$keep/left"
            continue
        fi
        keep_original "$path" "$keep"
        replace_file "$path" "$archive"
        printf '%s\n' "$path" >> "$keep/log"
    done < "$keep/expected"
    trap 'exit 143' TERM
    [ "$is_stopped" = no ] || exit 143
}

# The file's mode and Git id in the folder's list, or none.
find_file_identity() {
    local identity
    identity=$(printf '%s\n' "$1" | grep -F -- "	$2" | read_path_identity "$2")
    printf '%s\n' "${identity:-none}"
}

# The mode and Git id of the path's file line among the lines read from standard input.
read_path_identity() {
    local entry_type state mode blob bytes path
    while IFS='	' read -r entry_type state mode blob bytes path; do
        if [ "$entry_type" = file ] && [ "$path" = "$1" ]; then
            printf '%s %s\n' "$mode" "$blob"
            return 0
        fi
    done
}

keep_original() {
    local path=$1 keep=$2
    (cd "${JOURNAL_PROJECT_ROOT:?}" && { [ -e "./$path" ] || [ -L "./$path" ]; }) || return 0
    mkdir -p "$keep/files/$(dirname "$path")"
    cp -P "${JOURNAL_PROJECT_ROOT:?}/$path" "$keep/files/$path"
}

# The journal's version of the file, or none when the journal no longer has it.
replace_file() {
    local path=$1 archive=$2
    (cd "${JOURNAL_PROJECT_ROOT:?}" && unlink "./$path" 2> /dev/null || :)
    if [ -s "$archive" ] && tar -tf "$archive" | grep -qxF -- "$path"; then
        tar -xf "$archive" -C "${JOURNAL_PROJECT_ROOT:?}" -- "$path"
    fi
}

main() {
    make_work_folder
    case "${1:-}" in
        get)
            [ "$#" -ge 2 ] || fail "$(print_text tools.usage_journal_tools_get)"
            shift
            fetch_files "$@"
            ;;
        send)
            [ "$#" -ge 2 ] || fail "$(print_text tools.usage_journal_tools_send)"
            shift
            send_files "$@"
            ;;
        start)
            [ "$#" -eq 2 ] || fail "$(print_text tools.usage_journal_tools_start)"
            start_transfer "$2"
            ;;
        preview)
            [ "$#" -eq 2 ] || fail "$(print_text tools.usage_journal_tools_preview)"
            preview_transfer "$2"
            ;;
        *) fail "$(print_text tools.choose_preview_send_get)" ;;
    esac
}

main "$@"
