#!/bin/sh
# Removes the folders named in REMOVE, one on each line, from the snapshots at SNAPSHOTS, and prints the name of each that
# is left. A name that is not that of a snapshot is left alone. With WRITE it puts TEXT, packed with base64, in the file at
# that path in the snapshots.
set -eu

main() {
    local snapshots=${SNAPSHOTS:-/snapshots}
    printf '%s\n' "${REMOVE:-}" | grep -xE '[0-9a-z]{26}' | while read -r name; do
        remove "$snapshots/$name"
    done
    [ -z "${WRITE:-}" ] || write_text "$snapshots/$WRITE"
    find "$snapshots" -mindepth 1 -maxdepth 1 -type d -exec basename {} \;
}

# The files of a project keep their modes, so its folders may refuse a removal until they can be written in.
remove() {
    [ ! -d "$1" ] || find "$1" -type d ! -perm -u+rwx -exec chmod u+rwx {} \;
    rm -rf "$1"
}

write_text() {
    mkdir -p "${1%/*}"
    printf '%s' "${TEXT:?}" | base64 -d > "$1.new"
    mv -f "$1.new" "$1"
}

main "$@"
