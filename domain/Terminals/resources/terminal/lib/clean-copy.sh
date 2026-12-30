# Makes copies of a project that share their files with one clean copy, where the disk can clone a folder: twenty agents
# that start together then write a fraction. Anywhere else, and whenever a step fails, Git writes the files itself.

# The clean copies, one for each project and commit. A copy of an agent never stands here, and nothing works in one.
CLEAN_COPIES="${HOME:-}/.local/share/journal/clean-copies"
# The seconds one agent waits for another that makes the clean copy.
CLEAN_COPY_WAIT=60

# Adds a worktree with its files:  add_project_copy <project folder> <folder of the copy> <commit or branch> [option of git worktree add ...]
add_project_copy() {
    local root=$1 copy=$2 start=$3 clean
    shift 3
    # The files are those of the commit the copy stands on, also when the branch it starts from moves meanwhile.
    git -C "$root" worktree add --no-checkout "$@" "$copy" "$start" || return 1
    if [ "$(ls -A "$copy")" != .git ]; then
        printf '%s\n' 'Cannot make the separate copy: its folder is not empty.' >&2
        return 1
    fi
    if clean=$(prepare_clean_copy "$root" "$(git -C "$copy" rev-parse HEAD)"); then
        if clone_into "$clean" "$copy"; then
            return
        else
            [ "$?" -ne 2 ] || return 1
        fi
    fi
    # The folder is new and holds nothing of anybody.
    git -C "$copy" reset --quiet --hard
}

# The folder with the files of the commit as Git writes them, made when it is not there; fails where files cannot be cloned.
prepare_clean_copy() {
    local commit=$2 place clean
    place="$CLEAN_COPIES/$(printf '%s' "$1" | cksum | cut -d ' ' -f 1)"
    clean="$place/$commit"
    mkdir -p "$place" && can_clone "$place" || return 1
    if [ ! -f "$clean.ready" ]; then
        make_clean_copy "$1" "$commit" "$clean" || return 1
    fi
    touch "$clean.ready"
    printf '%s\n' "$clean"
}

# Whether a folder is cloned here without writing its files anew.
can_clone() {
    local try result=0
    try=$(mktemp -d "$1/.clone-XXXXXX") || return 1
    echo clone > "$try/file" && clone_folder "$try" "$try.copy" 2> /dev/null || result=1
    rm -rf -- "$try" "$try.copy"
    return "$result"
}

# A Mac clones the folder in one go, as a clone file by file writes as much as a copy:
#   clone_folder <folder> <folder that is not there yet>
clone_folder() {
    if [ "$(uname)" = Darwin ]; then
        /usr/bin/perl "$JOURNAL_BUNDLE/lib/clone-folder.pl" "$1" "$2" 2> /dev/null
    else
        cp -R --reflink=always "$1" "$2"
    fi
}

# One agent writes the files, from the clean copy before it where there is one, and the others wait for it.
make_clean_copy() {
    local root=$1 commit=$2 clean=$3 waited=0
    until mkdir "$clean.lock" 2> /dev/null; do
        [ ! -f "$clean.ready" ] || return 0
        waited=$((waited + 1))
        [ "$waited" -le $((CLEAN_COPY_WAIT * 5)) ] || return 1
        sleep 0.2
    done
    [ -f "$clean.ready" ] || write_clean_copy "$root" "$commit" "$clean" || {
        rm -rf -- "$clean" "$clean.index" "$clean.lock"
        return 1
    }
    rm -rf -- "$clean.lock"
}

write_clean_copy() {
    rm -rf -- "$3" && mkdir -p "$3" || return 1
    GIT_INDEX_FILE="$3.index" git -C "$1" read-tree "$2" &&
        GIT_INDEX_FILE="$3.index" git -C "$1" checkout-index --all --prefix="$3/" && : > "$3.ready"
    remove_old_clean_copies "$(dirname "$3")"
}

# A clean copy nobody used for a day goes, with what belongs to it.
remove_old_clean_copies() {
    local ready
    find "$1" -maxdepth 1 -name '*.ready' -mtime +0 2> /dev/null | while IFS= read -r ready; do
        rm -rf -- "${ready%.ready}" "${ready%.ready}.index" "$ready"
    done
}

# Puts a clone of the clean copy in the place of the new one, which holds only its link to the project. Git reads every file
# once to see that it is unchanged; nobody waits for that, and it holds up no command of the agent.
clone_into() {
    local clone="$2.clone"
    if ! clone_folder "$1" "$clone"; then
        rm -rf -- "$clone"
        return 1
    fi
    if ! mv "$2/.git" "$clone/.git"; then
        rm -rf -- "$clone"
        return 1
    fi
    if ! rmdir "$2"; then
        restore_copy_link "$clone" "$2"
        printf '%s\n' 'Cannot make the separate copy: its folder is not empty.' >&2
        return 2
    fi
    if ! mv "$clone" "$2"; then
        mkdir "$2" && restore_copy_link "$clone" "$2" || return 2
        return 1
    fi
    git -C "$2" read-tree HEAD || return 1
    git -C "$2" status --short > /dev/null 2>&1 < /dev/null &
}

# Restores the worktree link before discarding a clone that could not take its place.
restore_copy_link() {
    mv "$1/.git" "$2/.git" || return 1
    rm -rf -- "$1"
}
