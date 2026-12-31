#!/bin/sh
# Takes the ready images of a checkout inside the test's own recorded Docker project and says what is left to build.
set -eu

main() {
    local library
    cd "$HOME"
    for library in settings build image-inputs rolling-release development-release ready-images; do
        . "$JOURNAL_TEST_SOURCE/scripts/lib/$library.sh"
    done
    . "$JOURNAL_TEST_SOURCE/resources/terminal/lib/texts.sh"
    take_ready_images "$HOME/releases/$CHECKOUT" web hooks
    printf 'unbuilt=%s\n' "$UNBUILT"
}

main "$@"
