#!/bin/sh
# Moves the files of a transfer. MODE apply writes into TARGET each path in PATHS (one a line) that the archive ARCHIVE
# holds, and deletes each one it does not hold; an archive with any other entry changes nothing. MODE pack writes the
# paths of PATHS that SOURCE holds into ARCHIVE.
set -eu

main() {
    case "${MODE:-apply}" in
        pack) pack_files ;;
        *) apply_files ;;
    esac
}

apply_files() {
    cd "$TARGET"
    refuse_unchosen_entries
    delete_missing
    extract_archive
}

# Every entry of the archive must be one of the chosen paths, so nothing else in the folder can change.
refuse_unchosen_entries() {
    local entry
    [ -f "$ARCHIVE" ] || return 0
    tar -tf "$ARCHIVE" | while IFS= read -r entry; do
        grep -qxF -- "$entry" "$PATHS" || { echo "refused $entry"; exit 1; }
    done
}

# A chosen path the archive does not hold was deleted where the files came from.
delete_missing() {
    local listed path
    listed=$(mktemp)
    [ -f "$ARCHIVE" ] && tar -tf "$ARCHIVE" > "$listed"
    while IFS= read -r path; do
        grep -qxF -- "$path" "$listed" || rm -f -- "$path"
    done < "$PATHS"
    rm -f "$listed"
}

extract_archive() {
    [ -f "$ARCHIVE" ] || return 0
    tar -xf "$ARCHIVE" --no-same-owner
}

# The chosen paths that exist, packed with their modes and links as they are; none leaves no archive.
pack_files() {
    local existing path
    existing=$(mktemp)
    cd "$SOURCE"
    while IFS= read -r path; do
        if [ -e "$path" ] || [ -L "$path" ]; then
            printf '%s\n' "$path"
        fi
    done < "$PATHS" > "$existing"
    rm -f "$ARCHIVE"
    [ -s "$existing" ] && tar -cf "$ARCHIVE" -T "$existing"
    rm -f "$existing"
}

main "$@"
