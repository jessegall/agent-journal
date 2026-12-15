#!/bin/sh
# Runs a named project command using the inputs from the terminal menu or a chat command.
set -eu

fail() {
    printf 'journal: %s\n' "$1" >&2
    exit 2
}

# Sends the folder's file list, not its files, and prints the transfer the journal compares them in.
start_transfer() {
    local direction=$1 origin header list answer transfer
    case "$direction" in send|get) ;; *) fail 'Choose send or get.' ;; esac
    origin=$(cat "$JOURNAL_SERVER_FOLDER/origin")
    header=$(key_header)
    list=$(env FOLDER="$JOURNAL_PROJECT_ROOT" sh "$JOURNAL_BUNDLE/host/file-list.sh") || fail 'The files of this folder could not be listed.'
    answer=$(printf '%s\n' "$list" | curl -fsS -H "@$header" --data-urlencode "direction=$direction" \
        --data-urlencode 'list@-' "$origin/projects/transfers") || fail 'The journal did not take the file list.'
    rm -f "$header"
    transfer=$(printf '%s\n' "$answer" | sed -n 's/^transfer=//p')
    case "$transfer" in '' | *[!0-9A-Za-z]*) fail 'The journal did not start the transfer.' ;; esac
    printf '%s\n' "$transfer"
}

# Starts a transfer and prints what differs in both directions once the journal has looked.
preview_transfer() {
    local origin header transfer
    transfer=$(start_transfer "$1")
    origin=$(cat "$JOURNAL_SERVER_FOLDER/origin")
    header=$(key_header)
    print_preview "$origin" "$header" "$transfer"
}

# The folder's key as a header in a file only the user reads, so it never stands in a command line or a log.
key_header() {
    local header
    header=$(mktemp)
    chmod 600 "$header"
    printf 'Authorization: Bearer %s\n' "$(cat "$JOURNAL_SERVER_FOLDER/key")" > "$header"
    printf '%s' "$header"
}

# Asks until the journal has listed its own files, for two minutes at most.
print_preview() {
    local origin=$1 header=$2 transfer=$3 tries=0 answer
    while [ "$tries" -lt 120 ]; do
        answer=$(curl -fsS -H "@$header" "$origin/projects/transfers/$transfer") || fail 'The journal could not be reached.'
        case "$answer" in
            'status=previewing'*) tries=$((tries + 1)); sleep 1 ;;
            'status=failed'*) rm -f "$header"; fail 'The journal could not list its own files. Try again.' ;;
            *) rm -f "$header"; printf 'transfer\t%s\n' "$transfer"; printf '%s\n' "$answer" | sed 1d; return 0 ;;
        esac
    done
    rm -f "$header"
    fail 'The journal is still listing its files. Try again in a minute.'
}

# Sends the chosen files of a transfer the journal previewed: the named paths, or else those chosen on the project page
# or by default, with the history only after --history; then waits until they arrived, in the project's files or, with
# --copy, in a separate copy.
send_files() {
    local transfer=$1 copy=0 history= origin header preview paths archive list digest answer
    shift
    while [ "$#" -gt 0 ]; do
        case "$1" in
            --copy) copy=1 ;;
            --history) history=$(bundle_history) || fail 'The history holds a private file such as CLAUDE.local.md. Send without --history.' ;;
            *) break ;;
        esac
        shift
    done
    origin=$(cat "$JOURNAL_SERVER_FOLDER/origin")
    header=$(key_header)
    preview=$(curl -fsS -H "@$header" "$origin/projects/transfers/$transfer") || fail 'The journal could not be reached.'
    paths=$(mktemp)
    archive=$(mktemp)
    choose_paths "$preview" "$@" > "$paths"
    [ -s "$paths" ] || fail 'Nothing to send.'
    list=$(env FOLDER="$JOURNAL_PROJECT_ROOT" sh "$JOURNAL_BUNDLE/host/file-list.sh") || fail 'The files of this folder could not be listed.'
    digest=$(printf '%s' "$list" | sha256_of)
    refuse_unlisted_paths "$paths" "$list"
    pack_files "$paths" "$archive"
    answer=$(post_files "$origin" "$header" "$transfer" "$digest" "$paths" "$archive" "$copy" "$history") || fail 'The journal did not take the files. Look again and send.'
    rm -f "$paths" "$archive" "$history"
    wait_until_sent "$origin" "$header" "$transfer" "$copy"
}

# The paths named after the transfer, or else the ones chosen on the project page or by default.
choose_paths() {
    local preview=$1
    shift
    if [ "$#" -gt 0 ]; then
        printf '%s\n' "$@"
        return 0
    fi
    printf '%s\n' "$preview" | awk -F '\t' '$1 == "chosen" {print $2}'
}

# The journal names the files to send, so each one that exists here must stand in this folder's own list: nothing outside
# the folder, and no private file, ever leaves it.
refuse_unlisted_paths() {
    local paths=$1 list=$2 listed path
    listed=$(mktemp)
    printf '%s\n' "$list" | awk -F '\t' '$1 == "file" {print $6}' > "$listed"
    while IFS= read -r path; do
        refuse_unsafe_path "$path"
        { [ -e "$JOURNAL_PROJECT_ROOT/$path" ] || [ -L "$JOURNAL_PROJECT_ROOT/$path" ]; } || continue
        grep -qxF -- "$path" "$listed" || fail "The journal asked for a file that is not offered: $path"
    done < "$paths"
    rm -f "$listed"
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
    fail "The journal named a path outside this folder's files: $1"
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
    existing=$(mktemp)
    (cd "$JOURNAL_PROJECT_ROOT" && while IFS= read -r path; do [ -e "$path" ] || [ -L "$path" ] && printf '%s\n' "$path"; done) < "$paths" > "$existing"
    if [ -s "$existing" ]; then
        env COPYFILE_DISABLE=1 tar -cf "$archive" -C "$JOURNAL_PROJECT_ROOT" -T "$existing"
    else
        rm -f "$archive"
    fi
    rm -f "$existing"
}

post_files() {
    local origin=$1 header=$2 transfer=$3 digest=$4 paths=$5 archive=$6 copy=$7 history=$8
    set -- -fsS -H "@$header" -F "digest=$digest" -F "copy=$copy" -F "paths=<$paths"
    [ -f "$archive" ] && set -- "$@" -F "files=@$archive"
    [ -n "$history" ] && set -- "$@" -F "history=@$history"
    curl "$@" "$origin/projects/transfers/$transfer/files"
}

# A git bundle of the folder's whole history after showing its branches, commits, size and digest; refused when any
# commit holds CLAUDE.local.md or the .journal folder, also one deleted later.
bundle_history() {
    local bundle
    if git -C "$JOURNAL_PROJECT_ROOT" log --all --format= --name-only | grep -qE '(^|/)CLAUDE\.local\.md$|^\.journal/'; then
        return 1
    fi
    bundle=$(mktemp)
    git -C "$JOURNAL_PROJECT_ROOT" bundle create -q "$bundle" --all > /dev/null 2>&1 || return 1
    {
        printf 'History to send:\n'
        git -C "$JOURNAL_PROJECT_ROOT" bundle list-heads "$bundle"
        printf '%s commits, %s bytes, digest %s\n' "$(git -C "$JOURNAL_PROJECT_ROOT" rev-list --count --all)" \
            "$(wc -c < "$bundle" | tr -d ' ')" "$(sha256_of < "$bundle")"
    } >&2
    printf '%s' "$bundle"
}

sent_message() {
    case "$1" in
        1) printf 'Sent. The journal keeps them as a copy; use it from the project page.\n' ;;
        *) printf 'Sent. The journal now uses your files.\n' ;;
    esac
}

# Asks until the journal has the sent files, for ten minutes at most; a copy waits on the project page to be used.
wait_until_sent() {
    local origin=$1 header=$2 transfer=$3 copy=$4 tries=0 answer
    while [ "$tries" -lt 600 ]; do
        answer=$(curl -fsS -H "@$header" "$origin/projects/transfers/$transfer") || fail 'The journal could not be reached.'
        case "$answer" in
            'status=sending'*) tries=$((tries + 1)); sleep 1 ;;
            'status=completed'*) rm -f "$header"; sent_message "$copy"; return 0 ;;
            *) rm -f "$header"; fail 'Sending failed; the journal keeps its files. Look again and send.' ;;
        esac
    done
    rm -f "$header"
    fail 'The journal is still writing your files. Look at the project page in a minute.'
}

# Gets the chosen files of a transfer the journal previewed: the named paths, or else every change that only the journal
# made to a tracked file. A replaced file is kept outside the project first; one edited here since the preview is named.
get_files() {
    local transfer=$1 origin header preview paths list digest answer keep archive
    shift
    origin=$(cat "$JOURNAL_SERVER_FOLDER/origin")
    header=$(key_header)
    preview=$(curl -fsS -H "@$header" "$origin/projects/transfers/$transfer") || fail 'The journal could not be reached.'
    paths=$(mktemp)
    choose_paths "$preview" "$@" > "$paths"
    [ -s "$paths" ] || fail 'Nothing to get.'
    list=$(env FOLDER="$JOURNAL_PROJECT_ROOT" sh "$JOURNAL_BUNDLE/host/file-list.sh") || fail 'The files of this folder could not be listed.'
    digest=$(printf '%s' "$list" | sha256_of)
    curl -fsS -H "@$header" -F "digest=$digest" -F "paths=<$paths" "$origin/projects/transfers/$transfer/files" > /dev/null ||
        fail 'The journal did not take the choice. Look again and get.'
    answer=$(wait_until_ready "$origin" "$header" "$transfer")
    keep="$JOURNAL_SERVER_FOLDER/kept/$transfer"
    archive=$(mktemp)
    curl -fsS -H "@$header" -o "$archive" "$origin/projects/transfers/$transfer/files" || fail 'The files could not be downloaded. Get them again.'
    place_files "$answer" "$archive" "$keep"
    curl -fsS -H "@$header" -F "left=<$keep/left" "$origin/projects/transfers/$transfer/done" > /dev/null ||
        fail 'The journal could not be told the files arrived.'
    rm -f "$header" "$paths" "$archive"
    [ -s "$keep/left" ] && fail "Not done: the files above changed here since you looked. Replaced files are kept in $keep. Look again and get."
    printf 'Done. Replaced files are kept in %s.\n' "$keep"
}

# Asks until the journal packed the files, for five minutes at most, and prints its answer.
wait_until_ready() {
    local origin=$1 header=$2 transfer=$3 tries=0 answer
    while [ "$tries" -lt 300 ]; do
        answer=$(curl -fsS -H "@$header" "$origin/projects/transfers/$transfer") || fail 'The journal could not be reached.'
        case "$answer" in
            'status=sending'*) tries=$((tries + 1)); sleep 1 ;;
            'status=ready'*) printf '%s\n' "$answer"; return 0 ;;
            *) fail 'The journal could not pack the files. Look again and get.' ;;
        esac
    done
    fail 'The journal is still packing the files. Try again in a minute.'
}

# Places each expected file: one edited here since the preview is left alone; any other is kept first, then replaced
# from the archive or deleted when the journal no longer has it. Each placed path is logged, so a second run goes on.
place_files() {
    local answer=$1 archive=$2 keep=$3 kind path expected current list
    list=$(env FOLDER="$JOURNAL_PROJECT_ROOT" sh "$JOURNAL_BUNDLE/host/file-list.sh") || fail 'The files of this folder could not be listed.'
    mkdir -p "$keep"
    touch "$keep/log"
    : > "$keep/left"
    printf '%s\n' "$answer" | awk -F '\t' '$1 == "expect"' | while IFS='	' read -r kind path expected; do
        grep -qxF -- "$path" "$keep/log" && continue
        refuse_unsafe_path "$path"
        current=$(identity_in "$list" "$path")
        if [ "$current" != "$expected" ]; then
            printf 'Left alone, changed here since you looked: %s\n' "$path"
            printf '%s\n' "$path" >> "$keep/left"
            continue
        fi
        keep_original "$path" "$keep"
        replace_file "$path" "$archive"
        printf '%s\n' "$path" >> "$keep/log"
    done
}

# The file's mode and Git id in the folder's list, or none.
identity_in() {
    printf '%s\n' "$1" |
        awk -F '\t' -v path="$2" '$1 == "file" && $6 == path {print $3 " " $4; found = 1} END {if (!found) print "none"}'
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
    case "${1:-}" in
        get)
            [ "$#" -ge 2 ] || fail 'Usage: journal tools get TRANSFER [PATH...].'
            shift
            get_files "$@"
            ;;
        send)
            [ "$#" -ge 2 ] || fail 'Usage: journal tools send TRANSFER [--copy] [--history] [PATH...].'
            shift
            send_files "$@"
            ;;
        start)
            [ "$#" -eq 2 ] || fail 'Usage: journal tools start send|get.'
            start_transfer "$2"
            ;;
        preview)
            [ "$#" -eq 2 ] || fail 'Usage: journal tools preview send|get.'
            preview_transfer "$2"
            ;;
        *) fail 'Choose preview, send or get.' ;;
    esac
}

main "$@"
