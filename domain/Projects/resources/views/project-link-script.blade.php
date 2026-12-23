#!/bin/sh
# Links the folder it runs in to a journal project once the user says yes in the terminal: reports the machine and folder,
# keeps the key the journal answers with, installs the journal's client from its release when this machine has none, and
# adds the journal command here; fetched from an address with opens=1, it then opens the journal here.
set -eu

LINK_ADDRESS='{{ $linkAddress }}'
JOURNAL_ADDRESS='{{ $journalAddress }}'
CODE='{{ $code }}'
SERVER='{{ $serverName }}'
REPOSITORY='{{ $repository }}'
BRANCH='{{ $branch }}'
COMMIT='@foreach ($commit as $installed){{ $installed }}@endforeach'
OPENS='{{ $opensJournal ? 'yes' : '' }}'

main() {
    local folder remote answer key private bundle jq_tools=
    require_tools
    folder=$(pwd -P)
    remote=$(git_remote)
    private=$(mktemp -d)
    # shellcheck disable=SC2064
    trap "rm -rf -- '$private'; release_held_screen" EXIT
    if ! command -v jq > /dev/null 2>&1; then
        jq_tools=$(fetch_jq "$private")
        [ -z "$jq_tools" ] || PATH=$jq_tools:$PATH
    fi
    bundle=$(screen_bundle "$private")
    confirm_folder "$bundle" "$private" "$folder"
    answer=$(report_folder "$folder" "$remote")
    key=$(value_of key "$answer")
    exclude_journal_files
    keep_older_journal_folder
    keep_journal_files "$key"
    install_project_command
    remove_old_journal_function
    install_journal_command
    has_current_client || install_client_from_release "$private" "$jq_tools"
    note_folder "$folder"
    say "This folder is linked to the journal at $JOURNAL_ADDRESS."
    [ -z "$OPENS" ] || open_journal
}

# Whether a user sits at a terminal this script can ask, also when the script came through a pipe.
has_terminal() {
    (: < /dev/tty) 2> /dev/null
}

# A link that opens the journal keeps the confirm screen, its chosen row turning, until the journal's first screen draws
# over it; the journal runs in this same process, so it finds the screen held.
hold_for_journal() {
    [ -z "$OPENS" ] || hold_menu
}

# Prints a line for the user only while no menu holds the screen: a link that opens the journal keeps its screen until
# the journal's first screen draws over it.
say() {
    is_screen_held || printf '%s\n' "$1"
}

is_screen_held() {
    [ -f "${TMPDIR:-/tmp}/journal-held.$$" ]
}

# A link that stops before the journal takes over gives the terminal back.
release_held_screen() {
    is_screen_held || return 0
    { printf '\033[?25h\033[?1049l' > /dev/tty; } 2> /dev/null || :
    rm -f -- "${TMPDIR:-/tmp}/journal-held.$$"
}

# Opens the journal in the folder at once, as the journal command would; a run without a terminal only links.
open_journal() {
    has_terminal || return 0
    export JOURNAL_PAGE_OPENS_CHAT=yes
    exec sh .journal/journal < /dev/tty
}

# Brings jq from the journal's release for a machine without it, for the waiting screen and the journal command; prints
# the folder that holds it, or nothing when it could not be had.
fetch_jq() {
    download_release "$1" > /dev/null 2>&1 || return 0
    . "$1/release/scripts/lib/jq.sh"
    provide_jq "$1" 2> /dev/null
}

# The terminal screens to wait on: the installed client's, or else those of the journal's release, downloaded into the
# private folder and only installed once the folder is confirmed; nothing without a terminal or jq.
screen_bundle() {
    local clients
    has_terminal && [ -t 2 ] && command -v jq > /dev/null 2>&1 || return 0
    clients="${XDG_DATA_HOME:-$HOME/.local/share}/journal"
    # An older client lacks the journal's newer screens, so only a client of the journal's own version draws them.
    if has_current_client; then
        printf '%s/%s\n' "$clients" "$(cat "$clients/current")"
        return 0
    fi
    download_release "$1" > /dev/null 2>&1 || return 0
    . "$1/release/installer/lib/client.sh"
    copy_client_files "$1/release" "$1/client" > /dev/null 2>&1 || return 0
    printf '%s/client\n' "$1"
}

# curl reaches the journal.
require_tools() {
    command -v curl > /dev/null 2>&1 || fail "curl is missing"
}

# The folder's own remote, so the journal knows where the project comes from; nothing for a folder without one.
git_remote() {
    git remote get-url origin 2> /dev/null || true
}

# Tells the journal which machine and folder ran the script, which links them; prints the journal's answer with the key.
report_folder() {
    local machine
    machine=$(hostname)
    if [ -n "$2" ]; then
        curl -fsS -X POST -H "Authorization: Bearer $CODE" --data-urlencode "machine=$machine" --data-urlencode "folder=$1" --data-urlencode "remote=$2" "$LINK_ADDRESS" || fail "the journal refused the link: make a new link line on the project's page"
    else
        curl -fsS -X POST -H "Authorization: Bearer $CODE" --data-urlencode "machine=$machine" --data-urlencode "folder=$1" "$LINK_ADDRESS" || fail "the journal refused the link: make a new link line on the project's page"
    fi
}

# Waits until the owner confirms the folder: on the journal's waiting screen when there is one to draw, which ends by
# Asks in the terminal whether to link this folder: Enter links it, Esc stops; a run without a terminal links at once,
# as the line it runs came from the journal.
confirm_folder() {
    local status=0
    has_terminal || return 0
    if [ ! -f "$1/offline/link-confirm.json" ]; then
        printf 'Link %s to the journal at %s? Press Enter to link it, or Ctrl+C to stop.\n' "$3" "$JOURNAL_ADDRESS" > /dev/tty
        read -r _ < /dev/tty
        return 0
    fi
    jq -n --arg journal "$JOURNAL_ADDRESS" --arg folder "$3" '{journal: $journal, folder: $folder}' > "$2/screen.json"
    (JOURNAL_BUNDLE=$1 && . "$1/lib/menu.sh" && hold_for_journal && run_one_screen "$1/offline/link-confirm.json" "$2/screen.json" < /dev/tty > /dev/null 2> /dev/tty) ||
        status=$?
    [ "$status" -eq 0 ] || fail "the folder was not linked: run the line again to link it"
}

# One value of the journal's answer, which holds one name=value a line; nothing when the answer has no such line.
value_of() {
    printf '%s\n' "$2" | sed -n "s/^$1=//p" | head -n 1
}

# A .journal an older journal made, one without the journal's project command, is renamed to .journal.bak (.journal.bak.2
# and so on when one exists) before the new one is set up; a current one stays.
keep_older_journal_folder() {
    local backup=.journal.bak count=1
    [ -d .journal ] || return 0
    if grep -q 'Journal linked project script' .journal/journal 2> /dev/null; then
        return 0
    fi
    while [ -e "$backup" ]; do
        count=$((count + 1))
        backup=.journal.bak.$count
    done
    mv .journal "$backup" || fail "the older .journal folder could not be renamed"
    say "The older .journal folder was renamed to $backup."
}

# The journal's address and the key stay in the folder, under the journal's name, readable by the user alone.
keep_journal_files() {
    umask 077
    mkdir -p ".journal/$SERVER"
    printf '%s\n' "$JOURNAL_ADDRESS" > ".journal/$SERVER/origin"
    printf '%s\n' "$1" > ".journal/$SERVER/key"
    chmod 600 ".journal/$SERVER/origin" ".journal/$SERVER/key"
}

# Git leaves the journal's files out of the project without a change to its ignore file, in a worktree or a subfolder
# too; the key is never kept where Git would stage it.
exclude_journal_files() {
    local exclude
    command -v git > /dev/null 2>&1 || return 0
    git rev-parse --is-inside-work-tree > /dev/null 2>&1 || return 0
    if git ls-files --error-unmatch .journal > /dev/null 2>&1; then
        fail "the folder .journal is already in Git: take it out with git rm -r --cached .journal, then run the line again"
    fi
    exclude=$(git rev-parse --git-path info/exclude) || fail "Git did not say where its exclude file is"
    mkdir -p "$(dirname "$exclude")"
    grep -qxF '.journal/' "$exclude" 2> /dev/null || printf '.journal/\n' >> "$exclude"
    grep -qxF '.journal.bak*' "$exclude" 2> /dev/null || printf '.journal.bak*\n' >> "$exclude"
    git check-ignore -q --no-index ".journal/$SERVER/key" ||
        fail "Git would not leave the journal's key out: add .journal/ to the project's .gitignore, then run the line again"
}

# The folder's own journal command, for a machine whose path holds another program called journal.
install_project_command() {
    cat > .journal/journal <<'JOURNAL_PROJECT_COMMAND'
{!! $journalCommand !!}JOURNAL_PROJECT_COMMAND
    chmod 700 .journal/journal
}

# Notes in the user's own folder that the user linked this one, so the journal command starts here without a question; a
# client too old to note it asks nothing either.
note_folder() {
    local clients client
    clients="${XDG_DATA_HOME:-$HOME/.local/share}/journal"
    client="$clients/$(cat "$clients/current")"
    [ -f "$client/lib/linked-folders.sh" ] || return 0
    . "$client/lib/linked-folders.sh"
    note_linked_folder "$1" "$SERVER" "$JOURNAL_ADDRESS" || fail "the link could not be noted on this machine"
}

# The first way of linking put a journal function in the shell's start files that runs a stub this journal no longer
# serves, and that function would run before the journal command; it is taken out with its stub.
remove_old_journal_function() {
    local file
    for file in "$HOME/.zshrc" "$HOME/.bashrc" "$HOME/.bash_profile" "$HOME/.profile"; do
        [ -f "$file" ] && grep -q '^# >>> agent journal >>>$' "$file" || continue
        sed '/^# >>> agent journal >>>$/,/^# <<< agent journal <<<$/d' "$file" > "$file.journal-new" || continue
        cat "$file.journal-new" > "$file"
        rm -f -- "$file.journal-new"
        say "Removed the old journal function from $file; open a new terminal before you run journal."
    done
    rm -rf -- "$HOME/.agent-journal/stub"
}

# The journal command on the path runs the project command of the nearest linked folder; another program of that name
# stays as it is, and where the shell would not find the command, the line says how to start a chat here.
install_journal_command() {
    local bin
    bin=$(command_folder)
    mkdir -p "$bin"

    if [ -e "$bin/journal" ] && ! grep -q 'Journal project launcher' "$bin/journal" 2> /dev/null; then
        say "Another program called journal is in $bin and was left alone; start a chat here with: sh .journal/journal"
        return 0
    fi

    cat > "$bin/journal" <<'JOURNAL_COMMAND'
{!! $journalCommand !!}JOURNAL_COMMAND
    chmod 755 "$bin/journal"
    say_how_to_start "$bin"
}

# The folder for the journal command: the one asked for, else the first folder of the user's own on the PATH that can
# be written, else ~/.local/bin.
command_folder() {
    local folder
    if [ -n "${JOURNAL_BIN_FOLDER:-}" ]; then
        printf '%s\n' "$JOURNAL_BIN_FOLDER"
        return 0
    fi
    for folder in "$HOME/.local/bin" "$HOME/bin"; do
        if on_path "$folder" && [ -w "$folder" ]; then
            printf '%s\n' "$folder"
            return 0
        fi
    done
    printf '%s\n' "$HOME/.local/bin"
}

on_path() {
    case ":$PATH:" in
        *":$1:"*) return 0 ;;
        *) return 1 ;;
    esac
}

# Where the shell finds no journal command at all, the line says how to start a chat here instead.
say_how_to_start() {
    command -v journal > /dev/null 2>&1 && return 0
    say "$1 is not on your PATH; add it, or start a chat here with: $1/journal"
}

# A client of the journal's own version is used as it is; an older one is refreshed from the release, and stays until
# the new one is complete. A journal that does not know its version keeps any client.
has_current_client() {
    local clients
    has_client || return 1
    [ -n "$COMMIT" ] || return 0
    clients="${XDG_DATA_HOME:-$HOME/.local/share}/journal"
    [ "$(cat "$clients/current")" = "$COMMIT" ]
}

# A client another link or the installer put on this machine.
has_client() {
    local clients commit
    clients="${XDG_DATA_HOME:-$HOME/.local/share}/journal"
    commit=$(cat "$clients/current" 2> /dev/null) || return 1
    [ -f "$clients/$commit/launcher.sh" ]
}

# Downloads and unpacks the release the journal was installed from into the private folder, once.
download_release() {
    [ ! -d "$1/release" ] || return 0
    command -v tar > /dev/null 2>&1 || fail "tar is missing"
    curl -fsSL "$REPOSITORY/archive/refs/heads/$BRANCH.tar.gz" -o "$1/release.tar.gz" ||
        download_private_release "$1/release.tar.gz" ||
        fail "the journal's release could not be downloaded: check your internet connection and run the line again"
    mkdir "$1/release"
    tar -xzf "$1/release.tar.gz" --strip-components=1 -C "$1/release" || fail "the journal's release could not be unpacked"
}

# Downloads the release of a journal from a private repository on GitHub, with the key of GitHub's own command here. curl
# reads the key from a pipe, so it stands in no command line.
download_private_release() {
    local key name=${REPOSITORY#https://github.com/}
    [ "$name" != "$REPOSITORY" ] || return 1
    key=$(gh auth token 2> /dev/null) || return 1
    printf 'user = "x-access-token:%s"\n' "$key" |
        curl -fsSL -K - "https://api.github.com/repos/$name/tarball/$BRANCH" -o "$1"
}

# Installs the journal's client from its release, downloaded into the private folder; the release brings its own
# installer.
install_client_from_release() (
    local private=$1 jq_tools=$2 commit
    say 'Installing the journal command on this machine.'
    download_release "$private"
    . "$private/release/scripts/lib/release.sh"
    . "$private/release/installer/lib/client.sh"
    commit=$(commit_of_release "$private/release.tar.gz")
    [ -n "$commit" ] || fail "the journal's release holds no commit"
    install_client "$private/release" "$commit" "$REPOSITORY" "$BRANCH" || fail "the journal command could not be installed"
    keep_client_jq "$jq_tools" || :
)

# A failed link gives the terminal back before it says why, so the reason stays on the screen.
fail() {
    release_held_screen
    printf 'The link failed: %s.\n' "$1" >&2
    exit 1
}

main "$@"
