#!/bin/sh
# Starts the driver DRIVER (claude by default) through the launcher's run_driver with a mock of it that writes each
# argument it got on a line of the file args and its context reader in the file reader, given the flags a person typed after journal and the start screen's
# SKIP_FLAG, WEB_FLAG for an agent that is kept from the web, COMPACT_WINDOW as the size its context is compacted at, and
# START_OTHER_MODELS as the models to go on with, and LAST_CHOICE as a line of the settings of the
# chat's last run with Codex.
set -u

start_with_flags() {
    local bundle=$HOME/bundle
    mkdir -p "$bundle" "$HOME/project" "$HOME/server" "$HOME/config" "$HOME/tools"
    # shellcheck disable=SC1091
    . "$RELEASE/installer/lib/client.sh"
    copy_client_files "$RELEASE" "$bundle"
    local driver=${DRIVER:-claude}
    printf '#!/bin/sh\nfor argument in "$@"; do printf "%%s\\n" "$argument"; done > "$HOME/args"\nprintf "%%s\\n" "$JOURNAL_CONTEXT_USAGE_READER" > "$HOME/reader"\n' > "$HOME/tools/$driver"
    chmod +x "$HOME/tools/$driver"
    printf 'http://127.0.0.1:1\n' > "$HOME/server/origin"
    printf '[features]\nhooks = true\n' > "$HOME/config/journal.toml"
    printf '%s\n' '{"skipDangerousModePermissionPrompt": true, "modelSettings": {"opus": {"autoCompactWindow": 900000}}}' \
        > "$HOME/config/settings.json"
    JOURNAL_COMPACT_WINDOW=${COMPACT_WINDOW:-}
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
    . "$bundle/lib/drivers/$driver.sh"
    if [ -n "${LAST_CHOICE:-}" ]; then
        mkdir -p "$HOME/last"
        printf '%s\n' "$LAST_CHOICE" > "$HOME/last/config.toml"
        copy_run_choices "$HOME/config" "$HOME/last"
    fi
    (run_driver "$driver" "$HOME/config" token sonnet high "${SKIP_FLAG:-}" "${WEB_FLAG:-}" --dangerously-skip-permissions --model opus \
        --chrome 'a b' --effort=max -- --raw 'x y') || :
}

start_with_flags
