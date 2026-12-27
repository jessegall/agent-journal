#!/bin/sh
# Copies the newest transcript of SESSION_ID, with the folder of the same name beside it, from the accounts under ACCOUNTS
# to the account at TARGET, over an older one there. Ends with 3 when no account has it.
set -eu

NOWHERE=3

main() {
    local accounts=${ACCOUNTS:-/accounts} target=${TARGET:-/target} id=${SESSION_ID:?} newest place
    newest=$(newest_transcript "$accounts" "$target" "$id")
    [ -n "$newest" ] || exit "$NOWHERE"
    case $newest in "$target"/*) return 0 ;; esac
    place=${newest#"$accounts"/*/}
    copy_session "${newest%/*}" "$target/${place%/*}" "$id"
}

# The time a transcript was last written stays with its copy, so the one an agent worked in last is the newest.
newest_transcript() {
    find "$1" "$2" -type f -name "*$3*" -exec ls -t {} + | head -n 1
}

copy_session() {
    mkdir -p "$2"
    cp -R -P -p "$1"/*"$3"* "$2/"
}

main "$@"
