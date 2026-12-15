#!/bin/sh
# Runs one step about the journal command's client named by STEP: keep keeps a jq the installer brought beside the
# client, run starts the journal command of a linked project whose client prints where it finds jq.
set -eu

# shellcheck disable=SC1091
. "$RELEASE/installer/lib/client.sh"

main() {
    case "$STEP" in
        keep) keep_brought_jq ;;
        run) run_journal_command ;;
    esac
}

# A jq the installer brought, kept for the client.
keep_brought_jq() {
    mkdir -p "$HOME/brought"
    printf '#!/bin/sh\necho brought-jq\n' > "$HOME/brought/jq"
    keep_client_jq "$HOME/brought"
}

# A linked project with one server and an installed client whose launcher says which jq it would run.
run_journal_command() {
    local clients=$HOME/.local/share/journal commit=0123456789abcdef0123456789abcdef01234567
    mkdir -p "$HOME/project/.journal/server" "$clients/$commit" "$clients/bin"
    printf 'http://localhost:1\n' > "$HOME/project/.journal/server/origin"
    printf '%064d\n' 0 > "$HOME/project/.journal/server/key"
    cp "$RELEASE/resources/host-scripts/journal-stub.sh" "$HOME/project/.journal/journal"
    printf '%s\n' "$commit" > "$clients/current"
    printf 'command -v jq\n' > "$clients/$commit/launcher.sh"
    printf '#!/bin/sh\n' > "$clients/bin/jq"
    chmod 700 "$clients/bin/jq"
    sh "$HOME/project/.journal/journal"
}

main "$@"
