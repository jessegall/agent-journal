#!/bin/sh
# Prepares a chat folder through the launcher's write_chat_config for the program PROGRAM (claude by default) in a project
# that holds skills of its own, and starts a mock of the program that writes its arguments and its config folder.
set -u

# Installs the client from the release as the installer does, into this home, and prints its folder.
install_test_client() {
    (
        cd "$RELEASE" || exit 1
        . scripts/lib/release.sh
        . installer/lib/client.sh
        XDG_DATA_HOME=$HOME/data install_client "$RELEASE" test https://example.com/journal version-6 > /dev/null
    ) || return 1
    printf '%s\n' "$HOME/data/journal/test"
}

start_in_project() {
    local bundle program=${PROGRAM:-claude} config
    mkdir -p "$HOME/project/.journal/server" "$HOME/project/.claude/skills/mine" "$HOME/project/.agents/skills/shared" \
        "$HOME/project/.codex/skills/coded" "$HOME/tools"
    bundle=$(install_test_client) || exit 1
    printf 'mine\n' > "$HOME/project/.claude/skills/mine/SKILL.md"
    printf 'shared\n' > "$HOME/project/.agents/skills/shared/SKILL.md"
    printf 'coded\n' > "$HOME/project/.codex/skills/coded/SKILL.md"
    printf '#!/bin/sh\nprintf "%%s\\n" "$@" "config=${CLAUDE_CONFIG_DIR:-$CODEX_HOME}" > "$HOME/args"\n' > "$HOME/tools/$program"
    chmod +x "$HOME/tools/$program"
    printf 'http://127.0.0.1:1\n' > "$HOME/project/.journal/server/origin"
    PATH="$HOME/tools:$PATH"
    JOURNAL_BUNDLE=$bundle
    JOURNAL_SERVER_FOLDER=$HOME/project/.journal/server
    JOURNAL_PROJECT_ROOT=$HOME/project
    export PATH JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT
    sed '$d' "$bundle/launcher.sh" > "$HOME/launcher-functions.sh"
    # shellcheck disable=SC1091
    . "$HOME/launcher-functions.sh"
    # shellcheck disable=SC1091
    . "$bundle/lib/programs/$program.sh"
    config=$(write_chat_config http://127.0.0.1:1 chatone) || exit 1
    printf '%s\n' "$config" > "$HOME/config-path"
    (run_program "$program" "$config" token sonnet high '') || :
}

start_in_project
