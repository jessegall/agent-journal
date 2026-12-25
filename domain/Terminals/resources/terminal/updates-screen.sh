#!/bin/sh
# Asks whether the terminals of a journal on this computer take its newest files by themselves, and keeps the answer.
# Only a key press in a terminal gives it. Usage: updates-screen.sh <address of the journal>
set -u

JOURNAL_BUNDLE=${JOURNAL_BUNDLE:-$(dirname "$0")}
# shellcheck disable=SC1091
. "$JOURNAL_BUNDLE/lib/digest.sh"
# shellcheck disable=SC1091
. "$JOURNAL_BUNDLE/lib/signed-request.sh"
# shellcheck disable=SC1091
. "$JOURNAL_BUNDLE/lib/journal-updates.sh"
# shellcheck disable=SC1091
. "$JOURNAL_BUNDLE/lib/menu.sh"

main() {
    local values status=0 UPDATES_ORIGIN=$1
    if ! has_menu_terminal; then
        print_text updates.no_terminal >&2
        exit 1
    fi
    if ! is_private_address "$1/"; then
        print_text updates.open_address address "$1" >&2
        exit 1
    fi
    keep_work_folder
    values=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || exit 1
    write_choices "$1" > "$values" && run_screen "$JOURNAL_BUNDLE/offline/updates.json" "$values" || status=$?
    return "$status"
}

# The values of the screen: the address, and which of the two answers holds now.
write_choices() {
    local answer=ask
    ! updates_by_itself "$1" || answer=always
    jq -n --arg journal "$1" --arg answer "$answer" '{journal: $journal,
        mark_always: (if $answer == "always" then "chosen" else "option" end),
        mark_ask: (if $answer == "ask" then "chosen" else "option" end)}'
}

main "$@"
