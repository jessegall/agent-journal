# Installs the journal's client, the files the journal command runs on this machine, from an unpacked release of the
# journal's repository into ~/.local/share/journal/<commit>, and makes it the one the command runs.
# Sourced by install.sh and by a folder's link script.

# The folder every installed client lies in, one folder for each commit.
print_client_folder() {
    printf '%s/journal\n' "${XDG_DATA_HOME:-$HOME/.local/share}"
}

# Copies each file of the release's list to its place in the client, then points current at it: a half copied client is
# never the one that runs.
install_client() {
    local release=$1 commit=$2 repository=$3 branch=$4 clients staged
    clients=$(print_client_folder)
    mkdir -p "$clients" && chmod 700 "$clients" || return 1
    if [ ! -f "$clients/$commit/launcher.sh" ]; then
        staged=$(mktemp -d "$clients/.$commit.XXXXXXXX") || return 1
        copy_client_files "$release" "$staged" || {
            rm -rf -- "$staged"
            return 1
        }
        printf '%s\n' "$repository" > "$staged/repository"
        printf '%s\n' "$branch" > "$staged/branch"
        rm -rf -- "${clients:?}/$commit"
        mv "$staged" "$clients/$commit" || return 1
    fi
    cp "$clients/$commit/run-newest.sh" "$clients/run-newest.sh.new" &&
        mv "$clients/run-newest.sh.new" "$clients/run-newest.sh" || return 1
    printf '%s\n' "$commit" > "$clients/current.new" && mv "$clients/current.new" "$clients/current" || return 1
    renew_journal_command "$clients/$commit"
    clear_old_clients "$clients" "$commit"
}

# Removes the clients nobody needs: all but the newest three, the one that runs now and each one a program on this
# machine still runs from, as an open terminal keeps its own; and the half copies of installations that broke off.
clear_old_clients() {
    local clients=$1 commit=$2 programs client kept=0
    find "$clients" -maxdepth 1 -type d -name '.*.????????' -mmin +1440 -exec rm -rf -- {} + 2> /dev/null || :
    # Without the list of programs nobody knows which are in use, so all stay.
    programs=$(ps -A -ww -o args= 2> /dev/null) && [ -n "$programs" ] || return 0
    # shellcheck disable=SC2012
    ls -t "$clients" | while read -r client; do
        is_client_version "$client" || continue
        kept=$((kept + 1))
        [ "$kept" -gt 3 ] && [ "$client" != "$commit" ] || continue
        case $programs in *"/$client/"*) continue ;; esac
        rm -rf -- "${clients:?}/$client"
    done
    return 0
}

# Whether the name is that of a commit, as the folder of a client has.
is_client_version() {
    [ "${#1}" -eq 40 ] || return 1
    case $1 in *[!0-9a-f]*) return 1 ;; esac
}

# Puts the client's journal command in place of an older one of the journal on this machine; another program of that name
# stays as it is. The one of version 4 is kept beside it as journal-4, which the new one starts in a project of that version.
renew_journal_command() {
    local command
    for command in "$HOME/.local/bin/journal" "$HOME/bin/journal" "$(command -v journal)"; do
        [ -f "$command" ] && [ ! -L "$command" ] && [ -w "$command" ] || continue
        if grep -q '^# agent-journal: the journal command' "$command" 2> /dev/null; then
            cp -p "$command" "$command-4" || continue
        else
            grep -q 'Journal project launcher' "$command" 2> /dev/null || continue
        fi
        cp "$1/journal-command.sh" "$command.new.$$" && chmod 755 "$command.new.$$" && mv -f "$command.new.$$" "$command"
    done
    return 0
}

# Keeps the jq the installer brought beside the client, so the journal command finds it on a machine without one.
keep_client_jq() {
    local clients
    [ -n "$1" ] || return 0
    clients=$(print_client_folder)
    mkdir -p "$clients/bin" && cp "$1/jq" "$clients/bin/jq" && chmod 700 "$clients/bin/jq"
}

# Each line of the list holds the file's place in the client and its path in the release, apart by a tab.
copy_client_files() {
    local release=$1 client=$2 target source tab
    tab=$(printf '\t')
    while IFS=$tab read -r target source; do
        [ -n "$target" ] || continue
        mkdir -p "$client/$(dirname "$target")" && cp "$release/$source" "$client/$target" || return 1
    done < "$release/installer/client-files.txt"
}
