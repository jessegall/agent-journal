#!/bin/sh
# Prints how the services a new version brings are started, for a journal that had an app and a front door.
set -eu

main() {
    . "$JOURNAL_TEST_SOURCE/scripts/lib/development-release.sh"

    previous_services() { printf '%s\n' app web; }
    development_compose() {
        shift
        case "$*" in
            'config --services')
                printf '%s\n' app web queue tunnel artifact-viewer guest-chat demos file-edits connections notices
                ;;
            *) printf '%s\n' "$*" ;;
        esac
    }

    start_added_services new old
}

main "$@"
