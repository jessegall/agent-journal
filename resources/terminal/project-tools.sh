#!/bin/sh
# Runs a named project command using the inputs from the terminal menu or a chat command.
set -eu

fail() {
    printf 'journal: %s\n' "$1" >&2
    exit 2
}

push_project() {
    local repository=$1 volume=$2 target=$3 attempt command
    case "$volume" in /*) ;; *) fail 'Enter the absolute path of the Journal volume.' ;; esac
    case "$repository" in https://*) ;; *) fail 'Enter the HTTPS address of a public Git repository.' ;; esac
    attempt=$(date +%s)
    if [ -z "$target" ]; then
        exec sh "$JOURNAL_BUNDLE/host/project-push.sh" "$volume" "$repository" "$attempt"
    fi

    case "$target" in -*|*[!A-Za-z0-9._@-]*) fail 'Enter an SSH host or user@host.' ;; esac
    command=$(jq -nr --args '$ARGS.positional | map(@sh) | join(" ")' -- sh -s -- "$volume" "$repository" "$attempt")
    exec ssh "$target" "$command" < "$JOURNAL_BUNDLE/host/project-push.sh"
}

# Sends the folder's file list, not its files, and prints what differs in both directions once the journal has looked.
preview_transfer() {
    local direction=$1 origin header list answer transfer
    case "$direction" in send|get) ;; *) fail 'Choose send or get.' ;; esac
    origin=$(cat "$JOURNAL_SERVER_FOLDER/origin")
    header=$(key_header)
    list=$(env FOLDER="$JOURNAL_PROJECT_ROOT" sh "$JOURNAL_BUNDLE/host/file-list.sh") || fail 'The files of this folder could not be listed.'
    answer=$(printf '%s\n' "$list" | curl -fsS -H "@$header" --data-urlencode "direction=$direction" \
        --data-urlencode 'list@-' "$origin/projects/transfers") || fail 'The journal did not take the file list.'
    transfer=$(printf '%s\n' "$answer" | sed -n 's/^transfer=//p')
    [ -n "$transfer" ] || fail 'The journal did not start the transfer.'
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

# Sends the chosen files of a transfer the journal previewed: the named paths, or else every change that only this
# machine made to a tracked file; then waits until the journal uses them.
send_files() {
    local transfer=$1 origin header preview paths archive list digest answer
    shift
    origin=$(cat "$JOURNAL_SERVER_FOLDER/origin")
    header=$(key_header)
    preview=$(curl -fsS -H "@$header" "$origin/projects/transfers/$transfer") || fail 'The journal could not be reached.'
    paths=$(mktemp)
    archive=$(mktemp)
    choose_paths "$preview" "$@" > "$paths"
    [ -s "$paths" ] || fail 'Nothing to send.'
    list=$(env FOLDER="$JOURNAL_PROJECT_ROOT" sh "$JOURNAL_BUNDLE/host/file-list.sh") || fail 'The files of this folder could not be listed.'
    digest=$(printf '%s' "$list" | sha256_of)
    pack_files "$paths" "$archive"
    answer=$(post_files "$origin" "$header" "$transfer" "$digest" "$paths" "$archive") || fail 'The journal did not take the files. Look again and send.'
    rm -f "$paths" "$archive"
    wait_until_sent "$origin" "$header" "$transfer"
}

# The paths named after the transfer, or the send changes of the preview that are not changed on both sides and are tracked.
choose_paths() {
    local preview=$1
    shift
    if [ "$#" -gt 0 ]; then
        printf '%s\n' "$@"
        return 0
    fi
    printf '%s\n' "$preview" | awk -F '\t' '$1 == "send" && $2 != "changed_on_both_sides" && $4 == "tracked" {print $6}'
}

sha256_of() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum | cut -c1-64
    else
        shasum -a 256 | cut -c1-64
    fi
}

# An archive of the chosen files the machine still has; a deleted one is sent by its name alone.
pack_files() {
    local paths=$1 archive=$2 existing
    existing=$(mktemp)
    (cd "$JOURNAL_PROJECT_ROOT" && while IFS= read -r path; do [ -e "$path" ] || [ -L "$path" ] && printf '%s\n' "$path"; done) < "$paths" > "$existing"
    if [ -s "$existing" ]; then
        tar -cf "$archive" -C "$JOURNAL_PROJECT_ROOT" -T "$existing"
    else
        rm -f "$archive"
    fi
    rm -f "$existing"
}

post_files() {
    local origin=$1 header=$2 transfer=$3 digest=$4 paths=$5 archive=$6
    if [ -f "$archive" ]; then
        curl -fsS -H "@$header" -F "digest=$digest" -F "paths=<$paths" -F "files=@$archive" "$origin/projects/transfers/$transfer/files"
    else
        curl -fsS -H "@$header" -F "digest=$digest" -F "paths=<$paths" "$origin/projects/transfers/$transfer/files"
    fi
}

# Asks until the journal uses the sent files, for ten minutes at most.
wait_until_sent() {
    local origin=$1 header=$2 transfer=$3 tries=0 answer
    while [ "$tries" -lt 600 ]; do
        answer=$(curl -fsS -H "@$header" "$origin/projects/transfers/$transfer") || fail 'The journal could not be reached.'
        case "$answer" in
            'status=sending'*) tries=$((tries + 1)); sleep 1 ;;
            'status=completed'*) rm -f "$header"; printf 'Sent. The journal now uses your files.\n'; return 0 ;;
            *) rm -f "$header"; fail 'Sending failed; the journal keeps its files. Look again and send.' ;;
        esac
    done
    rm -f "$header"
    fail 'The journal is still writing your files. Look at the project page in a minute.'
}

main() {
    case "${1:-}" in
        send)
            [ "$#" -ge 2 ] || fail 'Usage: journal tools send TRANSFER [PATH...].'
            shift
            send_files "$@"
            ;;
        preview)
            [ "$#" -eq 2 ] || fail 'Usage: journal tools preview send|get.'
            preview_transfer "$2"
            ;;
        push)
            [ "$#" -eq 4 ] || fail 'Usage: journal tools push REPOSITORY VOLUME SSH-HOST (empty for a mounted volume).'
            push_project "$2" "$3" "$4"
            ;;
        *) fail 'Choose push, preview or send.' ;;
    esac
}

main "$@"
