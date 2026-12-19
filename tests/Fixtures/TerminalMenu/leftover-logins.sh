#!/bin/sh
# Runs the question about logins earlier chats left in a project, with a mock screen that keeps what it was shown and
# gives the choice the test names.
set -eu

# shellcheck disable=SC1091
. "$RELEASE/resources/terminal/lib/texts.sh"
# shellcheck disable=SC1091
. "$RELEASE/domain/Terminals/resources/terminal/lib/connection-check.sh"

main() {
    JOURNAL_TEXTS="$RELEASE/resources/terminal/texts.tsv"
    JOURNAL_BUNDLE="$RELEASE/domain/Terminals/resources/terminal"
    JOURNAL_PROJECT_ROOT="$HOME/project"
    JOURNAL_SERVER_FOLDER="$HOME/project/.journal/server"
    local status=0
    # The question is asked only on a terminal, so the step runs in one of its own.
    if [ "${IN_TERMINAL:-no}" = no ]; then
        export IN_TERMINAL=yes
        script -q -e -c "sh '$0' 2> '$HOME/faults'" /dev/null < /dev/null > /dev/null || status=$?
        exit "$status"
    fi
    offer_leftover_logins_removal
}

# Mocks the screen: keeps its name and its values, and ends as the choice the test names would.
screen_act() {
    basename "$1" .json >> "$HOME/shown"
    cp "$2" "$HOME/values"
    [ "$CHOICE" = remove ]
}

main "$@"
