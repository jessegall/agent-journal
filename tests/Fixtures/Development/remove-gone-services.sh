#!/bin/sh
# Prints what Docker is told when a release no longer has some services of the one before:
#   remove-gone-services.sh "<services before>" "<services now>"
set -eu

main() {
    # The calls go beside the errors, which the release leaves out for some of them.
    exec 3>&2
    . "$JOURNAL_TEST_SOURCE/scripts/lib/rolling-release.sh"

    print_text() { :; }
    previous_release() { printf 'compose %s\n' "$*" >&3; [ "$NO_CONTAINERS" = yes ] || printf '%s\n' first second; }
    docker() { printf '%s\n' "$*" >&3; }

    remove_gone_services "$JOURNAL_BEFORE" "$JOURNAL_NOW" previous_release
}

main "$@"
