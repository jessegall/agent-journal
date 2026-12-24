#!/bin/sh
# Writes two past Claude Code sessions of a project, both with the last prompt PROMPT and the newer one with the title
# TITLE, lists them as the sessions screen does, then starts a mock of Claude in a new chat folder on the newer one.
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

write_sessions() {
    local folder
    folder=$(print_sessions_folder "$HOME/.claude" "$HOME/project")
    mkdir -p "$folder"
    {
        printf '{"type":"user"}\n'
        jq -nc --arg prompt "$PROMPT" '{type: "last-prompt", lastPrompt: $prompt}'
    } > "$folder/older.jsonl"
    touch -t 202601010000 "$folder/older.jsonl"
    {
        printf '{"type":"user"}\n'
        jq -nc --arg title "$TITLE" '{type: "ai-title", aiTitle: $title}'
        jq -nc --arg prompt "$PROMPT" '{type: "last-prompt", lastPrompt: $prompt}'
    } > "$folder/newer.jsonl"
    touch -t 202602010000 "$folder/newer.jsonl"
    write_continued_copy "$folder/newer.jsonl"
}

# The newer session went on in an earlier chat, whose folder holds the longer copy of it.
write_continued_copy() {
    local copy
    copy=$(print_sessions_folder "$JOURNAL_SERVER_FOLDER/chats/earlier" "$JOURNAL_PROJECT_ROOT")
    mkdir -p "$copy"
    { cat "$1"; printf '{"type":"continued"}\n'; } > "$copy/newer.jsonl"
    touch -t 202603010000 "$copy/newer.jsonl"
}

resume_in_project() {
    local bundle config
    mkdir -p "$HOME/project/.journal/server" "$HOME/tools"
    bundle=$(install_test_client) || exit 1
    printf '#!/bin/sh\nprintf "%%s\\n" "$@" > "$HOME/args"\n' > "$HOME/tools/claude"
    chmod +x "$HOME/tools/claude"
    printf 'http://127.0.0.1:1\n' > "$HOME/project/.journal/server/origin"
    PATH="$HOME/tools:$PATH"
    JOURNAL_BUNDLE=$bundle
    JOURNAL_SERVER_FOLDER=$HOME/project/.journal/server
    JOURNAL_PROJECT_ROOT=$HOME/project
    export PATH JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT
    sed '$d' "$bundle/launcher.sh" > "$HOME/launcher-functions.sh"
    # shellcheck disable=SC1091
    . "$HOME/launcher-functions.sh"
    load_driver claude || exit 1
    write_sessions
    list_driver_sessions "$HOME/project" > "$HOME/sessions.json"
    find_session_run "$HOME/project" newer > "$HOME/run-of-newer"
    find_session_run "$HOME/project" older > "$HOME/run-of-older" || :
    config=$(write_chat_config http://127.0.0.1:1 chatone) || exit 1
    printf '%s\n' "$config" > "$HOME/config-path"
    print_sessions_folder "$config" "$HOME/project" > "$HOME/resumed-folder"
    copy_resumed_session "$config" newer
    (run_driver claude "$config" token sonnet high '' '') || :
}

resume_in_project
