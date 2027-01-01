#!/bin/sh
# Runs one development handover inside the test's own recorded Docker project.
set -eu

main() {
    local library
    cd "$HOME"
    for library in settings random artifact-viewer ports demos dumps cluster-journal rolling-release update-status development-release \
        build image-inputs ready-images connected-services jq; do
        . "$JOURNAL_TEST_SOURCE/scripts/lib/$library.sh"
    done
    . "$JOURNAL_TEST_SOURCE/resources/terminal/lib/texts.sh"
    [ -z "${OLDER_SCRIPTS:-}" ] || lack_what_the_release_brought
    run_development_release "$HOME/updates" "$HOME/updates/development-work" "$HOME/updates/development-release"
}

# The scripts of a release before the one that comes in: no password for guests of chats and nothing of demos.
lack_what_the_release_brought() {
    write_viewer_password() { write_password "$VIEWER_PASSWORD_FILE"; }
    unset -f switch_demos_on prepare_demo_sockets
}

main "$@"
