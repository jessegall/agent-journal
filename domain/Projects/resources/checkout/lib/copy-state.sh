# Reads what the copy of a project holds that is in no other place, and keeps its loose files when it is removed. Sourced by
# prepare.sh for a worktree in a volume and by the terminals for a copy on a user's machine.

# The days the loose files of a copy that was removed stay.
CHANGES_DAYS=7
# The minutes the measured size of a copy counts, as measuring reads every file.
SIZE_MINUTES=1440
# The commits below the one a copy stands on that its files are compared with.
HISTORY_LIMIT=500

# Reads what is in no other place than the copy: the commit it stands on in COPY_HEAD, its loose files in COPY_FILES and
# its commits that are merged nowhere in COPY_COMMITS, one to a line. Fails when git does not say it.
#   read_copy <copy> <branch, or nothing for a copy on no branch of its own>
read_copy() {
    local output status=0
    output=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    COPY_HEAD=$(run_git_in "$1" rev-parse --verify --quiet HEAD) &&
        run_git_in "$1" status --porcelain --no-renames --untracked-files=all -z > "$output" &&
        COPY_COMMITS=$(print_unmerged "$1" "$2") || status=1
    COPY_FILES=$(tr '\0' '\n' < "$output" | cut -c 4-)
    rm -f -- "$output"
    [ "$status" -ne 0 ] || [ -z "$COPY_FILES" ] || ! holds_no_work "$1" || COPY_FILES=
    return "$status"
}

# Whether the loose files of the copy are nothing of its own: it was never checked out and is still empty, as after a
# start that broke off, or its files stand as in a commit it came from. holds_no_work <copy>
holds_no_work() {
    local index folder status=0
    [ -n "$(run_git_in "$1" ls-files | head -n 1)" ] ||
        [ -n "$(find "$1" -mindepth 1 -maxdepth 1 ! -name .git -print | head -n 1)" ] || return 0
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    index=$(run_git_in "$1" rev-parse --absolute-git-dir)/index
    # The index of the copy saves reading each unchanged file again; one that never got its files is made from HEAD.
    if [ -n "$(run_git_in "$1" ls-files | head -n 1)" ]; then
        cp "$index" "$folder/index" || status=1
    else
        GIT_INDEX_FILE="$folder/index" run_git_in "$1" read-tree HEAD || status=1
    fi
    [ "$status" -eq 0 ] && GIT_INDEX_FILE="$folder/index" run_git_in "$1" add --all &&
        stands_in_history "$1" "$(GIT_INDEX_FILE="$folder/index" run_git_in "$1" write-tree)" || status=1
    rm -rf -- "$folder"
    return "$status"
}

# Whether one of the last commits the copy stands on has exactly these files: stands_in_history <copy> <tree>
stands_in_history() {
    [ -n "$2" ] && run_git_in "$1" log -n "$HISTORY_LIMIT" --format=%T HEAD | grep -qx "$2"
}

# Git in the copy, which starts no program of its settings and takes no lock the agent may wait for.
run_git_in() {
    git -c core.fsmonitor=false --no-optional-locks -C "$@" 2> /dev/null
}

# The bytes the copy takes, with all that git ignores in it: print_copy_size <copy>
print_copy_size() {
    local kilobytes
    kilobytes=$(du -sk "$1" 2> /dev/null | cut -f 1)
    [ -z "$kilobytes" ] || printf '%s\n' "$((kilobytes * 1024))"
}

# The same, measured again only once it is a day old. Git's own folder of the copy keeps it, and goes with the copy.
#   print_known_copy_size <copy>
print_known_copy_size() {
    local note
    note=$(run_git_in "$1" rev-parse --absolute-git-dir)/journal-size
    [ -n "$(find "$note" -prune -mmin "-$SIZE_MINUTES" 2> /dev/null)" ] || print_copy_size "$1" > "$note" || return 0
    cat "$note"
}

# The commits of the copy with their subjects, the newest first, whose change is on no other branch: not as the same commit,
# and not as one taken over under another id on the branch it came from or on that of the project folder.
#   print_unmerged <copy> <branch>
print_unmerged() {
    local copy=$1 branch=$2 root base upstream taken='' commit commits
    root=$(print_project_of "$copy") || return 1
    base=$(run_git_in "$copy" config --get "branch.$branch.journalBase") || base=
    if [ -n "$branch" ]; then
        commits=$(run_git_in "$copy" rev-list HEAD "refs/heads/$branch" --not --exclude="$branch" --branches) || return 1
    else
        commits=$(run_git_in "$copy" rev-list HEAD --not --branches) || return 1
    fi
    [ -n "$commits" ] || return 0
    for upstream in "$base" "$(run_git_in "$root" rev-parse --verify --quiet HEAD)"; do
        [ -z "$upstream" ] || taken="$taken$(run_git_in "$copy" cherry "$upstream" HEAD | sed -n 's/^- //p')
"
    done
    for commit in $commits; do
        case "
$taken" in *"
$commit
"*) continue ;; esac
        is_plain_merge "$copy" "$commit" || run_git_in "$copy" log -1 --format='%h %s' "$commit"
    done
}

# Whether the commit only brings branches together and changes nothing itself: is_plain_merge <copy> <commit>
is_plain_merge() {
    local changed
    run_git_in "$1" rev-parse --verify --quiet "$2^2" > /dev/null || return 1
    changed=$(run_git_in "$1" diff-tree --cc --name-only --no-commit-id "$2") || return 1
    [ -z "$changed" ]
}

# The project folder the copy was made from.
print_project_of() {
    run_git_in "$1" worktree list --porcelain | sed -n '1s/^worktree //p' | grep .
}

# Keeps the loose files of the copy as a patch that names the commit it stands on, and prints its path; prints nothing
# when there are none. Fails when they could not be kept.
#   keep_changes <copy> <branch> <folder of the patches>
keep_changes() {
    local file index status=0
    [ -n "$COPY_FILES" ] || return 0
    file="$3/$(printf '%s' "$2" | tr / -)-$(printf '%s' "$COPY_HEAD" | cut -c 1-12).patch"
    mkdir -p "$3" && chmod 700 "$3" && index=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    {
        printf 'The loose files of %s, on commit %s\n\n' "$2" "$COPY_HEAD"
        GIT_INDEX_FILE="$index/index" run_git_in "$1" read-tree HEAD &&
            GIT_INDEX_FILE="$index/index" run_git_in "$1" add --all &&
            GIT_INDEX_FILE="$index/index" run_git_in "$1" diff --cached --binary --no-ext-diff --no-textconv HEAD
    } > "$file" || status=1
    rm -rf -- "$index"
    [ "$status" -eq 0 ] && printf '%s\n' "$file"
}

# Removes the patches of copies that were removed long ago: remove_old_changes <folder of the patches>
remove_old_changes() {
    [ ! -d "$1" ] || find "$1" -name '*.patch' -type f -mtime "+$CHANGES_DAYS" -exec rm -f -- {} +
}
