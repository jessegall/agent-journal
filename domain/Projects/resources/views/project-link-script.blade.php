#!/bin/sh
# Links the folder it runs in to a journal project: reports the folder, keeps the journal's key, copies the project
# where the journal's agents work, and adds the journal command.
set -eu

LINK_ADDRESS='{{ $linkAddress }}'
JOURNAL_ADDRESS='{{ $journalAddress }}'
CODE='{{ $code }}'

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

# The journal's address and the key stay in the folder, readable by the user alone.
keep_journal_files() {
    mkdir -p .journal
    umask 077
    printf '%s\n' "$JOURNAL_ADDRESS" > .journal/origin
    printf '%s\n' "$1" > .journal/key
    chmod 600 .journal/origin .journal/key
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

# The journal command names the journal the nearest linked folder belongs to.
install_journal_command() {
    local bin
    bin=${JOURNAL_BIN_FOLDER:-$HOME/.local/bin}
    mkdir -p "$bin"
    cat > "$bin/journal" <<'COMMAND'
#!/bin/sh
# Names the journal the nearest linked folder belongs to.
set -eu
folder=$(pwd -P)
while [ "$folder" != "/" ] && [ ! -f "$folder/.journal/origin" ]; do folder=$(dirname "$folder"); done
[ -f "$folder/.journal/origin" ] || { echo "No folder here is linked to a journal." >&2; exit 1; }
printf 'Linked to %s, from %s\n' "$(cat "$folder/.journal/origin")" "$folder"
COMMAND
    chmod 755 "$bin/journal"
}

fail() {
    printf 'The link failed: %s.\n' "$1" >&2
    exit 1
}

main "$@"
