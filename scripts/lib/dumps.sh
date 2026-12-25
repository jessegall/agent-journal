#!/bin/sh
# The dumps of the database an update makes in the backups folder. Sourced by update.sh.

# How many dumps stay.
DUMPS_KEPT=5

# Packs the dump; one that cannot be packed stays as it is, as the update goes on with either.
pack_dump() {
    gzip -f -- "$1" 2> /dev/null || [ -f "$1" ]
}

# Removes the older dumps once an update holds: each is the whole database, also what its users deleted since.
clear_old_dumps() {
    local dump
    # shellcheck disable=SC2012
    ls -1t "$1"/*.sql "$1"/*.sql.gz 2> /dev/null | tail -n +$((DUMPS_KEPT + 1)) | while read -r dump; do
        rm -f -- "$dump"
    done
    return 0
}
