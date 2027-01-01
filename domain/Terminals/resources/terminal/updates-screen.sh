#!/bin/sh
# Asks whether the terminals of a journal on this machine take its newest files by themselves, and keeps the answer.
# A key press alone answers. With the digest a chat offers, the display's folder keeps a one-time yes or no.
# Usage: updates-screen.sh <address of the journal> [<digest> <display folder>]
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
    if is_client_digest "${2:-}" && [ -d "${3:-}" ]; then
        ask_for_offer "$1" "$2" "$3" "$values"
        return
    fi
    write_choices "$1" > "$values" && run_screen "$JOURNAL_BUNDLE/offline/updates.json" "$values" || status=$?
    return "$status"
}

# Asks for the files of the digest alone, and leaves the setting as it is:
# ask_for_offer <origin> <digest> <display folder> <values file>
ask_for_offer() {
    local status=0
    HOME=/dev/null jq -n --arg journal "$1" '{journal: $journal}' > "$4" || return 1
    run_screen "$JOURNAL_BUNDLE/offline/renew-client.json" "$4" || status=$?
    case "$status" in
        0) updates_by_itself "$1" || printf '%s\n' "$2" > "$3/update-once" ;;
        1) printf '%s\n' "$2" > "$3/update-refused" ;;
        *) return "$status" ;;
    esac
    : > "$3/update-answered"
}
# The values of the screen: the address, and which of the two answers holds now.
write_choices() {
    local answer=ask
    ! updates_by_itself "$1" || answer=always
    HOME=/dev/null jq -n --arg journal "$1" --arg answer "$answer" '{journal: $journal,
        mark_always: (if $answer == "always" then "chosen" else "option" end),
        mark_ask: (if $answer == "ask" then "chosen" else "option" end)}'
}

main "$@"
