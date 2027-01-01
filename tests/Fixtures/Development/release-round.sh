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
    run_development_release "$HOME/updates" "$HOME/updates/development-work" "$HOME/updates/development-release"
}

main "$@"
