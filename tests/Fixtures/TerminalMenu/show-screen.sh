#!/bin/sh
# Shows the installer's screen named by SCREEN with the real menu library, for a test that drives the terminal, and
# writes what was chosen to the file result.
set -eu

main() {
    JOURNAL_BUNDLE="$RELEASE/resources/terminal"
    JOURNAL_TEXTS="$JOURNAL_BUNDLE/texts.tsv"
    export JOURNAL_BUNDLE JOURNAL_TEXTS
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/texts.sh"
    # shellcheck disable=SC1091
    . "$JOURNAL_BUNDLE/lib/menu.sh"
    run_one_screen "$RELEASE/installer/menus/$SCREEN.json" > "$HOME/result"
}

main "$@"
