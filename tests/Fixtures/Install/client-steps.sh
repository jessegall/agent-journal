#!/bin/sh
# Runs one step about the journal command's client named by STEP: keep keeps a jq the installer brought beside the
# client, run starts the journal command of a linked project whose client prints where it finds jq, named starts it with
# --server in a project linked to two journals, and unnamed starts it there without a terminal; clear removes the old
# clients beside a newer one.
set -eu

# shellcheck disable=SC1091
. "$RELEASE/installer/lib/client.sh"

main() {
    case "$STEP" in
        keep) keep_brought_jq ;;
        run) run_journal_command ;;
        named) start_linked_to_two --server second ;;
        unnamed) start_linked_to_two ;;
        clear) clear_beside_newer_clients ;;
        renew) renew_command_of_version_4 ;;
    esac
}

# The command of version 4 on this machine is renewed, then typed in a project of that version and in an empty folder.
renew_command_of_version_4() {
    local bin=$HOME/.local/bin clients=$HOME/.local/share/journal commit
    commit=$(printf '%040d' 1)
    mkdir -p "$bin" "$clients/$commit" "$HOME/older/.journal/src" "$HOME/older/deeper" "$HOME/empty"
    printf '#!/bin/sh\n# agent-journal: the journal command. It finds the project.\necho version 4: "$@"\n' > "$bin/journal"
    chmod 755 "$bin/journal"
    : > "$HOME/older/.journal/src/journal.sh"
    cp "$RELEASE/domain/Projects/resources/terminal/journal-command.sh" "$clients/$commit/"
    printf '#!/bin/sh\necho version 6: "$@"\n' > "$clients/$commit/project-command.sh"
    echo "$commit" > "$clients/current"
    renew_journal_command "$clients/$commit"
    renew_journal_command "$clients/$commit"
    (cd "$HOME/older/deeper" && "$bin/journal" claude)
    (cd "$HOME/empty" && "$bin/journal" claude)
}

# A jq the installer brought, kept for the client.
keep_brought_jq() {
    mkdir -p "$HOME/brought"
    printf '#!/bin/sh\necho brought-jq\n' > "$HOME/brought/jq"
    keep_client_jq "$HOME/brought"
}

# Six clients, the first the oldest: a program runs from the first and the second is the one the command runs. Beside them
# lie a half copy of two days ago and one of now, and a folder that is no client.
clear_beside_newer_clients() {
    local clients=$HOME/.local/share/journal number client
    for number in 1 2 3 4 5 6; do
        client=$clients/$(printf '%040d' "$number")
        mkdir -p "$client"
        touch -t "20260${number}010000" "$client"
    done
    mkdir -p "$clients/.$(printf '%040d' 7).abcdefgh" "$clients/.$(printf '%040d' 8).abcdefgh" "$clients/worktrees"
    touch -t 202601010000 "$clients/.$(printf '%040d' 7).abcdefgh" "$clients/worktrees"
    clear_old_clients "$clients" "$(printf '%040d' 2)"
    ls -A "$clients"
}

# The programs of a machine where a terminal still runs from the oldest client.
ps() {
    printf 'sh %s/.local/share/journal/%040d/launcher.sh\n' "$HOME" 1
}

# A linked project with one server and an installed client whose launcher says which jq it would run.
run_journal_command() {
    local clients=$HOME/.local/share/journal commit=0123456789abcdef0123456789abcdef01234567
    mkdir -p "$HOME/project/.journal/server" "$clients/$commit" "$clients/bin"
    printf 'http://localhost:1\n' > "$HOME/project/.journal/server/origin"
    printf '%064d\n' 0 > "$HOME/project/.journal/server/key"
    cp "$RELEASE/domain/Projects/resources/terminal/journal-command.sh" "$HOME/project/.journal/journal"
    printf '%s\n' "$commit" > "$clients/current"
    give_client_texts "$clients/$commit"
    printf 'command -v jq\n' > "$clients/$commit/launcher.sh"
    printf '#!/bin/sh\n' > "$clients/bin/jq"
    chmod 700 "$clients/bin/jq"
    sh "$HOME/project/.journal/journal"
}

# A project linked to two journals whose client prints which journal it was started for.
start_linked_to_two() {
    local clients=$HOME/.local/share/journal commit=0123456789abcdef0123456789abcdef01234567 server
    for server in first second; do
        mkdir -p "$HOME/project/.journal/$server"
        printf 'http://localhost:1\n' > "$HOME/project/.journal/$server/origin"
        printf '%064d\n' 0 > "$HOME/project/.journal/$server/key"
    done
    mkdir -p "$clients/$commit"
    cp "$RELEASE/domain/Projects/resources/terminal/journal-command.sh" "$HOME/project/.journal/journal"
    printf '%s\n' "$commit" > "$clients/current"
    give_client_texts "$clients/$commit"
    printf 'basename "$JOURNAL_SERVER_FOLDER"\n' > "$clients/$commit/launcher.sh"
    sh "$HOME/project/.journal/journal" "$@" < /dev/null
}

# The installed client's project command with its texts and the folders the user linked, the project among them.
give_client_texts() {
    mkdir -p "$1/lib"
    cp "$RELEASE/domain/Projects/resources/terminal/project-command.sh" "$1/project-command.sh"
    cp "$RELEASE/domain/Projects/resources/terminal/lib/linked-folders.sh" "$1/lib/linked-folders.sh"
    # shellcheck disable=SC1091
    . "$1/lib/linked-folders.sh"
    for server in "$HOME/project/.journal"/*/; do
        note_linked_folder "$(cd "$HOME/project" && pwd -P)" "$(basename "$server")" http://localhost:1
    done
    cp "$RELEASE/resources/terminal/lib/texts.sh" "$1/lib/texts.sh"
    cp "$RELEASE/resources/terminal/texts.tsv" "$1/texts.tsv"
}

main "$@"
