#!/bin/sh
# Gives Git the token it runs with for the journal's own address, where the journal passes Git on to GitHub.
#   journal-git-credential get   (JOURNAL_TOKEN in the environment, and JOURNAL_PROCESS in a background process)
set -eu

main() {
    [ "${1:-}" = get ] || exit 0
    [ -n "${JOURNAL_TOKEN:-}" ] || exit 0
    printf 'username=%s\npassword=%s\n' "${JOURNAL_PROCESS:-journal}" "$JOURNAL_TOKEN"
}

main "$@"
