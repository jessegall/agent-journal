#!/bin/sh
# Removes the folders named in REMOVE, one on each line, from the snapshots at SNAPSHOTS, and prints the name of each that
# is left. A name that is not that of a snapshot is left alone.
set -eu

main() {
    local snapshots=${SNAPSHOTS:-/snapshots}
    printf '%s\n' "${REMOVE:-}" | grep -xE '[0-9a-z]{26}' | while read -r name; do
        remove "$snapshots/$name"
    done
    find "$snapshots" -mindepth 1 -maxdepth 1 -type d -exec basename {} \;
}

# The files of a project keep their modes, so its folders may refuse a removal until they can be written in.
remove() {
    [ ! -d "$1" ] || find "$1" -type d ! -perm -u+rwx -exec chmod u+rwx {} \;
    rm -rf "$1"
}

main "$@"
