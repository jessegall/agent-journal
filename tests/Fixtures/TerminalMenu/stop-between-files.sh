#!/bin/sh
# Replaces two files with the project tools, told to stop while the first is replaced; writes the replaced ones to the
# file result.
set -u

main() {
    mkdir -p "$HOME/project"
    sed '$d' "$RELEASE/domain/Projects/resources/terminal/project-tools.sh" | sed '/lib\/texts.sh/d' > "$HOME/functions.sh"
    JOURNAL_BUNDLE=$HOME
    JOURNAL_PROJECT_ROOT=$HOME/project
    # shellcheck disable=SC1091
    . "$HOME/functions.sh"
    (mock_files && replace_files "$(printf 'expect\tone\tnone\nexpect\ttwo\tnone')" archive "$HOME/keep") || :
    cp "$HOME/keep/log" "$HOME/result"
}

# Mocks the folder's list and the replacing of a file, which is told to stop while it works.
mock_files() {
    list_project_files() {
        :
    }
    replace_file() {
        kill -TERM "$(sh -c 'printf "$PPID"')"
    }
}

main "$@"
