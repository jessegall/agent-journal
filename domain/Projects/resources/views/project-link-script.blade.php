#!/bin/sh
# Links the folder it runs in to a journal project: reports the folder, keeps the journal's key, copies the project
# where the journal's agents work, and adds the journal command that starts a chat here.
set -eu

LINK_ADDRESS='{{ $linkAddress }}'
JOURNAL_ADDRESS='{{ $journalAddress }}'
CODE='{{ $code }}'
SERVER='{{ $serverName }}'

main() {
    local folder remote answer key copy
    require_tools
    folder=$(pwd -P)
    remote=$(git_remote)
    answer=$(report_folder "$folder" "$remote")
    key=$(value_of key "$answer")
    copy=$(value_of copy "$answer")
    keep_journal_files "$key"
    exclude_journal_files
    copy_project "$folder" "$copy"
    install_project_command
    install_journal_command
    printf 'This folder is linked to the journal at %s.\n' "$JOURNAL_ADDRESS"
}

# curl reaches the journal and git copies the project.
require_tools() {
    command -v curl > /dev/null 2>&1 || fail "curl is missing"
}

# The folder's own remote, so the journal knows where the project comes from; nothing for a folder without one.
git_remote() {
    git remote get-url origin 2> /dev/null || true
}

# Tells the journal which folder ran the script; the journal answers with the key and the copy's folder.
report_folder() {
    local answer
    if [ -n "$2" ]; then
        answer=$(curl -fsS -X POST -H "Authorization: Bearer $CODE" --data-urlencode "folder=$1" --data-urlencode "remote=$2" "$LINK_ADDRESS") || fail "the journal refused the link: make a new link line on the project's page"
    else
        answer=$(curl -fsS -X POST -H "Authorization: Bearer $CODE" --data-urlencode "folder=$1" "$LINK_ADDRESS") || fail "the journal refused the link: make a new link line on the project's page"
    fi
    printf '%s\n' "$answer"
}

# One value of the journal's answer, which holds one name=value a line; nothing when the answer has no such line.
value_of() {
    printf '%s\n' "$2" | sed -n "s/^$1=//p" | head -n 1
}

# The journal's address and the key stay in the folder, under the journal's name, readable by the user alone.
keep_journal_files() {
    umask 077
    mkdir -p ".journal/$SERVER"
    printf '%s\n' "$JOURNAL_ADDRESS" > ".journal/$SERVER/origin"
    printf '%s\n' "$1" > ".journal/$SERVER/key"
    chmod 600 ".journal/$SERVER/origin" ".journal/$SERVER/key"
}

# Git leaves the journal's files out of the project without a change to its ignore file.
exclude_journal_files() {
    [ -d .git/info ] || return 0
    grep -qxF '.journal/' .git/info/exclude 2> /dev/null || printf '.journal/\n' >> .git/info/exclude
}

# The journal's agents work in their own copy, which this folder can pull from as its journal remote.
copy_project() {
    [ -n "$2" ] || return 0
    [ -d .git ] || { printf 'This folder is no git repository, so the journal keeps no copy of it yet.\n'; return 0; }
    [ -d "$2" ] || git clone --quiet "$1" "$2"
    git remote get-url journal > /dev/null 2>&1 || git remote add journal "$2"
}

# The folder's own journal command downloads the journal's launcher and starts a chat in this folder.
install_project_command() {
    cat > .journal/journal <<'JOURNAL_PROJECT_COMMAND'
{!! $projectCommand !!}JOURNAL_PROJECT_COMMAND
    chmod 700 .journal/journal
}

# The journal command on the path runs the project command of the nearest linked folder; another program of that name
# stays as it is.
install_journal_command() {
    local bin
    bin=${JOURNAL_BIN_FOLDER:-$HOME/.local/bin}
    mkdir -p "$bin"

    if [ -e "$bin/journal" ] && ! grep -q 'Journal project launcher' "$bin/journal" 2> /dev/null; then
        printf 'Another program called journal is in %s and was left alone; start a chat here with: sh .journal/journal\n' "$bin"
        return 0
    fi

    cat > "$bin/journal" <<'JOURNAL_COMMAND'
{!! $journalCommand !!}JOURNAL_COMMAND
    chmod 755 "$bin/journal"
}

fail() {
    printf 'The link failed: %s.\n' "$1" >&2
    exit 1
}

main "$@"
