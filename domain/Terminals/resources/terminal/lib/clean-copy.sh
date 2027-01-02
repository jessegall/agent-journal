# Makes copies of a project that share their files with one clean copy, where the disk can clone a folder: twenty agents
# that start together then write a fraction. Anywhere else, and whenever a step fails, Git writes the files itself.

# The clean copies, one for each project and commit. A copy of an agent never stands here, and nothing works in one.
CLEAN_COPIES="${HOME:-}/.local/share/journal/clean-copies"
# The seconds one agent waits for another that makes the clean copy.
CLEAN_COPY_WAIT=60
# How many clean copies of each project stay: those used last.
CLEAN_COPIES_KEPT=3

# Adds a worktree with its files:  add_project_copy <project folder> <folder of the copy> <commit or branch> [option of git worktree add ...]
add_project_copy() {
    local root=$1 copy=$2 start=$3 clean
    shift 3
    # The files are those of the commit the copy stands on, also when the branch it starts from moves meanwhile.
    register_worktree "$root" "$@" "$copy" "$start" || return 1
    if [ "$(ls -A "$copy")" != .git ]; then
        print_text launcher.copy_folder_taken >&2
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

# Git can inspect another worktree before its registration is complete. Serialize only that short metadata write.
register_worktree() {
    local root=$1 common
    shift
    set -- git -C "$root" worktree add --no-checkout "$@"
    common=$(git -C "$root" rev-parse --path-format=absolute --git-common-dir) || return 1
    if command -v flock > /dev/null; then
        flock -w 10 "$common/journal.lock" "$@"
    elif command -v lockf > /dev/null; then
        lockf -k -t 10 "$common/journal.lock" "$@"
    else
        "$@"
    fi
}

# The folder with the files of the commit as Git writes them, made when it is not there; fails where files cannot be cloned.
prepare_clean_copy() {
    local commit=$2 place clean
    place=$(clean_copy_place "$1")
    clean="$place/$commit"
    mkdir -p "$place" && can_clone "$place" || return 1
    [ -f "$place/.project" ] || printf '%s\n' "$1" > "$place/.project"
    if [ ! -f "$clean.ready" ]; then
        make_clean_copy "$1" "$commit" "$clean" || return 1
    fi
    touch "$clean.ready"
    printf '%s\n' "$clean"
}

# The cache folder belonging to a project on this machine.
clean_copy_place() {
    printf '%s/%s\n' "$CLEAN_COPIES" "$(printf '%s' "$1" | cksum | cut -d ' ' -f 1)"
}

# Associates an existing cache with the project whose terminal is reporting it.
remember_clean_copy_project() {
    local place
    [ -e "$1/.git" ] && [ -d "$CLEAN_COPIES" ] || return 0
    place=$(clean_copy_place "$1")
    [ -d "$place" ] && [ ! -f "$place/.project" ] || return 0
    printf '%s\n' "$1" > "$place/.project"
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
    trim_clean_copies "${3%/*}"
}

# Removes the clean copies of every project that has too many, for those a new one did not clear away.
sweep_clean_copies() {
    local place
    for place in "$CLEAN_COPIES"/*/; do
        trim_clean_copies "${place%/}"
    done
}

# Keeps the clean copies used last, and any used in the last hour, as an agent may be cloning it. One without too
# many starts no program:  trim_clean_copies <folder of the clean copies of a project>
trim_clean_copies() {
    local ready worktrees count=0
    set -- "$1"/*.ready
    [ "$#" -gt "$CLEAN_COPIES_KEPT" ] || return 0
    worktrees=$(print_clean_copy_worktrees "${1%/*}") || return 0
    # The names are commits, so none holds a space or a line break; the folder before them may hold spaces.
    ls -t "$@" | {
        set --
        while IFS= read -r ready; do
            count=$((count + 1))
            [ "$count" -gt "$CLEAN_COPIES_KEPT" ] || continue
            can_remove_clean_copy "${ready%.ready}" "$worktrees" && set -- "$@" "$ready"
        done
        [ "$#" -eq 0 ] || find "$@" -prune -mmin +60
    } | while IFS= read -r ready; do
        delete_clean_cache_copy "${ready%.ready}"
    done
}

# The worktrees of a project with their commits: none when its folder is gone, and a failure when Git cannot list them.
print_worktrees() {
    [ -d "$1" ] || return 0
    git -C "$1" worktree list --porcelain
}

# The old clean copies whose projects have no worktree at the cached commit.
print_clearable_clean_copies() {
    local place project worktrees ready commit newline='
'
    for place in "$CLEAN_COPIES"/*; do
        [ -f "$place/.project" ] || continue
        IFS= read -r project < "$place/.project" || continue
        worktrees=$(print_worktrees "$project") || continue
        set -- "$place"/*.ready
        [ -f "$1" ] || continue
        find "$@" -prune -mmin +60 -print | while IFS= read -r ready; do
            commit=${ready##*/}
            commit=${commit%.ready}
            case "$worktrees" in *"${newline}HEAD $commit$newline"*) continue ;; esac
            [ -d "${ready%.ready}" ] && [ ! -e "${ready%.ready}.lock" ] && printf '%s\n' "${ready%.ready}"
        done
    done
}

# Removes a clean copy only while its ready marker is old and no writer is using it.
remove_clean_cache_copy() {
    local worktrees
    [ -n "$(find "$1.ready" -prune -mmin +60 2> /dev/null)" ] || return 0
    worktrees=$(print_clean_copy_worktrees "${1%/*}") || return 0
    can_remove_clean_copy "$1" "$worktrees" || return 0
    delete_clean_cache_copy "$1"
}

# Lists the worktrees of the project that owns the cache folder.
print_clean_copy_worktrees() {
    local project
    [ -f "$1/.project" ] || return 0
    IFS= read -r project < "$1/.project" || return 1
    print_worktrees "$project"
}

# Whether the copy has no writer or worktree that uses its commit.
can_remove_clean_copy() {
    local commit=${1##*/} newline='
'
    [ ! -e "$1.lock" ] || return 1
    case "$2$newline" in *"${newline}HEAD $commit$newline"*) return 1 ;; esac
}

# Removes the copy and its metadata when no writer has started since the checks.
delete_clean_cache_copy() {
    [ ! -e "$1.lock" ] || return 0
    rm -rf -- "$1" "$1.index" "$1.ready"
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
        print_text launcher.copy_folder_taken >&2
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
