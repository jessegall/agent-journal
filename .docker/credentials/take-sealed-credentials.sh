#!/bin/sh
# Moves the sealed credentials an older install kept on the accounts volume into the credential service's own volume,
# owned by the service's user; with nothing left to move it changes nothing.
set -eu

main() {
    local old_folder=/srv/journal/accounts/.integrations
    local new_folder=/srv/journal/credentials
    [ -d "$old_folder" ] || return 0
    move_sealed_files "$old_folder" "$new_folder"
    rmdir "$old_folder"
}

move_sealed_files() {
    find "$1" -maxdepth 1 -type f -exec mv {} "$2/" \;
    find "$2" -maxdepth 1 -type f -exec chmod 0600 {} \;
    chown -R journal-credentials "$2"
}

main "$@"
