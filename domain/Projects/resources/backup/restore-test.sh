#!/bin/sh
# Restores BACKUP, opened with KEY, into the empty RESTORE and compares every file with SOURCE: its type, bits, owner,
# link and digest. Prints restore equal, restore differs <path> or restore damaged.
set -u

main() {
    local difference
    empty_folder "$RESTORE"
    unpack_backup "$BACKUP" "$RESTORE" || { echo "restore damaged"; return 0; }
    difference=$(find_difference "$SOURCE" "$RESTORE")
    if [ -z "$difference" ]; then echo "restore equal"; else echo "restore differs $difference"; fi
}

# A test that stopped halfway leaves files behind, so the restore starts empty.
empty_folder() {
    find "$1" -mindepth 1 -delete
}

# The key stays in a file only this script reads, and goes once the archive is unpacked.
unpack_backup() {
    local key failed
    key=/tmp/backup-key
    failed=/tmp/unpack-failed
    (umask 077 && printf '%s\n' "$KEY" > "$key")
    { age -d -i "$key" "$1" 2> /dev/null || touch "$failed"; } | { tar -C "$2" -xpf - 2> /dev/null || touch "$failed"; }
    rm -f "$key"
    [ ! -e "$failed" ]
}

# The first path whose facts differ between the two folders; nothing when every file is equal.
find_difference() {
    local source restored
    source=/tmp/source-files
    restored=/tmp/restored-files
    list_files "$1" > "$source"
    list_files "$2" > "$restored"
    diff "$source" "$restored" | sed -n 's/^[<>] \.\///p' | head -n 1 | cut -f 1
}

# One line per path with its facts, a link by its target as its bits mean nothing, each file also by its digest.
list_files() {
    (cd "$1" && find . -mindepth 1 ! -type l -printf '%p\t%y %m %U:%G\n' | sort)
    (cd "$1" && find . -type l -printf '%p\tl %U:%G %l\n' | sort)
    (cd "$1" && find . -type f -exec sha256sum {} + | sed 's/^\([0-9a-f]*\)  \(.*\)$/\2\tdigest \1/' | sort)
}

main "$@"
