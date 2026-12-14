#!/bin/sh
# Links the folder it runs in to a journal project: reports the computer and folder, waits until the owner confirms them on
# the project page, keeps the journal's key, installs the journal's client from its release when this computer has none,
# and adds the journal command that starts a chat here.
set -eu

LINK_ADDRESS='{{ $linkAddress }}'
STATUS_ADDRESS='{{ $statusAddress }}'
JOURNAL_ADDRESS='{{ $journalAddress }}'
CODE='{{ $code }}'
SERVER='{{ $serverName }}'
REPOSITORY='{{ $repository }}'
BRANCH='{{ $branch }}'

main() {
    local folder remote answer key
    require_tools
    folder=$(pwd -P)
    remote=$(git_remote)
    report_folder "$folder" "$remote"
    printf 'Confirm this folder on the project page at %s.\n' "$JOURNAL_ADDRESS"
    answer=$(wait_for_confirmation)
    key=$(value_of key "$answer")
    keep_journal_files "$key"
    exclude_journal_files
    install_project_command
    install_journal_command
    has_client || install_client_from_release
    printf 'This folder is linked to the journal at %s.\n' "$JOURNAL_ADDRESS"
}

# curl reaches the journal.
require_tools() {
    command -v curl > /dev/null 2>&1 || fail "curl is missing"
}

# The folder's own remote, so the journal knows where the project comes from; nothing for a folder without one.
git_remote() {
    git remote get-url origin 2> /dev/null || true
}

# Tells the journal which computer and folder ran the script; nothing is linked before the owner confirms them.
report_folder() {
    local machine
    machine=$(hostname)
    if [ -n "$2" ]; then
        curl -fsS -o /dev/null -X POST -H "Authorization: Bearer $CODE" --data-urlencode "machine=$machine" --data-urlencode "folder=$1" --data-urlencode "remote=$2" "$LINK_ADDRESS" || fail "the journal refused the link: make a new link line on the project's page"
    else
        curl -fsS -o /dev/null -X POST -H "Authorization: Bearer $CODE" --data-urlencode "machine=$machine" --data-urlencode "folder=$1" "$LINK_ADDRESS" || fail "the journal refused the link: make a new link line on the project's page"
    fi
}

# Asks every two seconds until the owner confirmed the folder; prints the journal's answer with the key.
wait_for_confirmation() {
    local answer tries=0
    while [ "$tries" -lt "${JOURNAL_LINK_TRIES:-300}" ]; do
        answer=$(curl -fsS "$STATUS_ADDRESS") || fail "the folder was cancelled on the project page, or its link line ran out"
        if [ "$(value_of status "$answer")" = confirmed ]; then
            printf '%s\n' "$answer"
            return 0
        fi
        sleep "${JOURNAL_LINK_WAIT:-2}"
        tries=$((tries + 1))
    done
    fail "nobody confirmed the folder in time: make a new link line on the project's page"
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

# A client another link or the installer put on this computer is used as it is.
has_client() {
    local clients commit
    clients="${XDG_DATA_HOME:-$HOME/.local/share}/journal"
    commit=$(cat "$clients/current" 2> /dev/null) || return 1
    [ -f "$clients/$commit/launcher.sh" ]
}

# Downloads the release the journal was installed from and installs its client; the release brings its own installer.
install_client_from_release() (
    local private commit
    command -v tar > /dev/null 2>&1 || fail "tar is missing"
    private=$(mktemp -d)
    trap 'rm -rf -- "$private"' EXIT
    printf 'Installing the journal command on this computer.\n'
    curl -fsSL "$REPOSITORY/archive/refs/heads/$BRANCH.tar.gz" -o "$private/release.tar.gz" ||
        fail "the journal's release could not be downloaded: check your internet connection and run the line again"
    mkdir "$private/release"
    tar -xzf "$private/release.tar.gz" --strip-components=1 -C "$private/release" || fail "the journal's release could not be unpacked"
    . "$private/release/scripts/lib/release.sh"
    . "$private/release/installer/lib/client.sh"
    commit=$(commit_of_release "$private/release.tar.gz")
    [ -n "$commit" ] || fail "the journal's release holds no commit"
    install_client "$private/release" "$commit" "$REPOSITORY" "$BRANCH" || fail "the journal command could not be installed"
)

fail() {
    printf 'The link failed: %s.\n' "$1" >&2
    exit 1
}

main "$@"
