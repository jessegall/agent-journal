#!/bin/sh
# Writes the files a transfer sent into the folder at TARGET: each path in PATHS (one a line) that the archive ARCHIVE
# holds is written from it, and each one it does not hold is deleted. An archive with any other entry changes nothing.
set -eu

main() {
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

# A chosen path the archive does not hold was deleted on the machine.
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

main "$@"
