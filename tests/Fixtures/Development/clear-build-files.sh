#!/bin/sh
# Clears the old versions inside the test's own recorded Docker project.
set -eu

main() {
    local library
    cd "$HOME"
    for library in settings docker-removal image-cleanup; do
        . "$JOURNAL_TEST_SOURCE/scripts/lib/$library.sh"
    done
    . "$JOURNAL_TEST_SOURCE/resources/terminal/lib/texts.sh"
    list_built_images() { :; }
    remove_unnamed_images() { :; }
    hold_only_journal() { [ "$ALONE" = yes ]; }
    clear_old_versions 2h
}

main "$@"
