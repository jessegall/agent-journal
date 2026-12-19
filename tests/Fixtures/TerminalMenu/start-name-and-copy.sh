#!/bin/sh
# Loads the launcher's functions and writes to the files names and copy: build_chat_values given a chosen name and given none,
# and the separate copy the launcher makes of a git folder when the start screen chose one.
set -u

load_launcher() {
    local bundle=$HOME/bundle
    mkdir -p "$bundle" "$HOME/project" "$HOME/server"
    # shellcheck disable=SC1091
    . "$RELEASE/installer/lib/client.sh"
    copy_client_files "$RELEASE" "$bundle"
    JOURNAL_BUNDLE=$bundle
    JOURNAL_SERVER_FOLDER=$HOME/server
    JOURNAL_PROJECT_ROOT=$HOME/project
    export JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT
    # The launcher without its last line, which would start it.
    sed '$d' "$bundle/launcher.sh" > "$HOME/launcher-functions.sh"
    # shellcheck disable=SC1091
    . "$HOME/launcher-functions.sh"
    cd "$HOME/project" || exit 1
}

write_names() {
    build_chat_values '{"program":"claude","name":"My chat"}' | jq -r .name > "$HOME/named"
    build_chat_values '{"program":"claude","name":""}' | jq -r .name > "$HOME/unnamed"
}

make_copy() {
    local copy
    cd "$HOME/project" || exit 1
    git init -q .
    git -c user.name=test -c user.email=test@example.com commit -q --allow-empty -m first
    copy=$(prepare_chat_folder '{"folder":"copy"}')
    printf '%s\n' "$copy" > "$HOME/copy"
    git -C "$copy" rev-parse --is-inside-work-tree > "$HOME/copy-is-worktree"
}

load_launcher
write_names
make_copy
