#!/bin/sh
# Prepares a chat folder through the launcher's write_chat_config for the driver DRIVER (claude by default) in a project
# that holds skills of its own, and starts a mock of the driver that writes its arguments and its config folder.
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

# The instruction files of the project: imports of a file of its own, of one that is not there, of two outside the
# project and of a link that leads out of it, and one that stands in code.
write_project_instructions() {
    printf 'outside\n' > "$HOME/outside.md"
    ln -s "$HOME/outside.md" "$1/link.md"
    printf '@AGENTS.md\nSee `@AGENTS.md` and @gone.md @../outside.md @link.md @~/outside.md\n' > "$1/CLAUDE.md"
    printf 'Write every date as 24 December.\n@.claude/deeper.md\n' > "$1/AGENTS.md"
    printf 'Round no amount.\n' > "$1/.claude/deeper.md"
    printf 'Only on this machine.\n' > "$1/CLAUDE.local.md"
}

start_in_project() {
    local bundle driver=${DRIVER:-claude} config
    mkdir -p "$HOME/project/.journal/server" "$HOME/project/.claude/skills/mine" "$HOME/project/.agents/skills/shared" \
        "$HOME/project/.codex/skills/coded" "$HOME/tools"
    bundle=$(install_test_client) || exit 1
    printf 'mine\n' > "$HOME/project/.claude/skills/mine/SKILL.md"
    printf 'shared\n' > "$HOME/project/.agents/skills/shared/SKILL.md"
    printf 'coded\n' > "$HOME/project/.codex/skills/coded/SKILL.md"
    write_project_instructions "$HOME/project"
    printf '#!/bin/sh\nprintf "%%s\\n" "$@" "config=${CLAUDE_CONFIG_DIR:-$CODEX_HOME}" > "$HOME/args"\n' > "$HOME/tools/$driver"
    chmod +x "$HOME/tools/$driver"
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
    . "$bundle/lib/drivers/$driver.sh"
    config=$(write_chat_config http://127.0.0.1:1 chatone) || exit 1
    printf '%s\n' "$config" > "$HOME/config-path"
    (run_driver "$driver" "$config" token sonnet high '' '') || :
}

start_in_project
