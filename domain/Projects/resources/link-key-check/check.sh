#!/bin/sh
# Exits 3 when the folder holds a journal link key outside the hidden .journal/<server> folder, such as in a .journal.bak.
# The hidden folder is mounted empty over the real one, so any key found here is one the agent would see.
set -u

main() {
    local found
    found=$(find_key "$FOLDER")
    [ -z "$found" ] || exit 3
}

# The first key file under any .journal folder or its backups.
find_key() {
    find "$1" -type f -name key -path '*/.journal*/*' -print 2> /dev/null | head -n 1
}

main "$@"
