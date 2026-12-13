#!/bin/sh
# Unpacks the files an earlier container packed into its scratch folder, and removes the archive once every file arrived.
#   journal-scratch-unpack <archive> <folder>
set -eu

main() {
    unpack_archive "$1" "$2"
    require_every_file "$1" "$2"
    rm -f "$1"
}

# Files already in the folder are written over by the packed ones, so a stopped run can simply run again.
unpack_archive() {
    tar -C "$2" -xf "$1"
}

# Each file of the archive stands in the folder now.
require_every_file() {
    local name
    tar -tf "$1" | while read -r name; do
        [ -e "$2/$name" ] || { echo "Missing after the copy: $name" >&2; exit 1; }
    done
}

main "$@"
