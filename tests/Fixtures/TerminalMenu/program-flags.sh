#!/bin/sh
# Starts the program PROGRAM (claude by default) through the launcher's run_program with a mock of it that writes each
# argument it got on a line of the file args and its context reader in the file reader, given the flags a person typed after journal and the start screen's
# SKIP_FLAG.
set -u

start_with_flags() {
    local bundle=$HOME/bundle
    mkdir -p "$bundle" "$HOME/project" "$HOME/server" "$HOME/config" "$HOME/tools"
    cp -R "$RELEASE/resources/terminal/." "$bundle/"
    local program=${PROGRAM:-claude}
    cp -R "$RELEASE/resources/terminal-programs/$program/." "$bundle/"
    printf '#!/bin/sh\nfor argument in "$@"; do printf "%%s\\n" "$argument"; done > "$HOME/args"\nprintf "%%s\\n" "$JOURNAL_CONTEXT_USAGE_READER" > "$HOME/reader"\n' > "$HOME/tools/$program"
    chmod +x "$HOME/tools/$program"
    printf 'http://127.0.0.1:1\n' > "$HOME/server/origin"
    PATH="$HOME/tools:$PATH"
    JOURNAL_BUNDLE=$bundle
    JOURNAL_SERVER_FOLDER=$HOME/server
    JOURNAL_PROJECT_ROOT=$HOME/project
    export PATH JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT
    # The launcher without its last line, which would start it.
    sed '$d' "$bundle/launcher.sh" > "$HOME/launcher-functions.sh"
    # shellcheck disable=SC1091
    . "$HOME/launcher-functions.sh"
    # shellcheck disable=SC1091
    . "$bundle/lib/programs/$program.sh"
    (run_program "$program" "$HOME/config" token sonnet high "${SKIP_FLAG:-}" --dangerously-skip-permissions --model opus \
        --chrome 'a b' --effort=max -- --raw 'x y') || :
}

start_with_flags
