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
    COPY_FILES=
    [ ! -s "$output" ] || COPY_FILES=$(tr '\0' '\n' < "$output" | cut -c 4-)
    rm -f -- "$output"
    [ "$status" -ne 0 ] || [ -z "$COPY_FILES" ] || ! holds_no_work "$1" || COPY_FILES=
    return "$status"
}

# Whether the loose files of the copy are nothing of its own: it was never checked out and is still empty, as after a
# start that broke off, or its files and what is staged each stand as in a commit it came from. holds_no_work <copy>
holds_no_work() {
    local index folder status=0
    [ -n "$(run_git_in "$1" ls-files | head -n 1)" ] ||
        [ -n "$(find "$1" -mindepth 1 -maxdepth 1 ! -name .git -print | head -n 1)" ] || return 0
    folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    index=$(run_git_in "$1" rev-parse --absolute-git-dir)/index
    stage_working_files "$1" "$folder/working" &&
        stands_in_history "$1" "$(GIT_INDEX_FILE="$folder/working" run_git_in "$1" write-tree)" || status=1
    # A copy that never got its files has no index, so nothing is staged in it.
    if [ "$status" -eq 0 ] && [ -f "$index" ]; then
        cp -p "$index" "$folder/staged" &&
            stands_in_history "$1" "$(GIT_INDEX_FILE="$folder/staged" run_git_in "$1" write-tree)" || status=1
    fi
    rm -rf -- "$folder"
    return "$status"
}

# Stages the working files of the copy in the index at the path and leaves its own as it is: stage_working_files <copy> <path>
stage_working_files() {
    # Its own index saves reading each unchanged file again and names what was added though git ignores it; one that
    # never got its files is made from HEAD. The copy keeps the time of the index, by which git tells what changed.
    if [ -n "$(run_git_in "$1" ls-files | head -n 1)" ]; then
        cp -p "$(run_git_in "$1" rev-parse --absolute-git-dir)/index" "$2" || return 1
    else
        GIT_INDEX_FILE="$2" run_git_in "$1" read-tree HEAD || return 1
    fi
    GIT_INDEX_FILE="$2" run_git_in "$1" add --all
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

# The copy's commits, newest first, whose change is on no other branch, on the remote's copy of its base, or taken over
# under another id on that base or the project folder's branch.
#   print_unmerged <copy> <branch>
print_unmerged() {
    local copy=$1 branch=$2 root base upstream taken='' commit commits
    root=$(print_project_of "$copy") || return 1
    base=$(run_git_in "$copy" config --get "branch.$branch.journalBase") || base=
    # One that is gone, such as a branch deleted at the remote, holds nothing.
    run_git_in "$copy" rev-parse --verify --quiet "$base^{commit}" > /dev/null || base=
    if [ -n "$branch" ]; then
        commits=$(run_git_in "$copy" rev-list HEAD "refs/heads/$branch" --not --exclude="$branch" --branches \
            ${base:+"$base"}) || return 1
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
    local listed newline='
'
    listed=$(run_git_in "$1" worktree list --porcelain)
    listed=${listed%%"$newline"*}
    case "$listed" in 'worktree '?*) printf '%s\n' "${listed#worktree }" ;; *) return 1 ;; esac
}

# Keeps the copy's loose files as a patch that names its commit, staged changes that differ in one beside it, and prints
# the path; nothing without loose files. Fails when a patch could not be kept.
#   keep_changes <copy> <branch> <folder of the patches>
keep_changes() {
    local file staged folder status=0
    [ -n "$COPY_FILES" ] || return 0
    file="$3/$(printf '%s' "$2" | tr / -)-$(printf '%s' "$COPY_HEAD" | cut -c 1-12).patch"
    staged="${file%.patch}-staged.patch"
    mkdir -p "$3" && chmod 700 "$3" && folder=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 1
    keep_staged_changes "$1" "$folder/staged" "$staged" || status=1
    {
        printf 'The loose files of %s, on commit %s\n\n' "$2" "$COPY_HEAD"
        [ ! -f "$staged" ] || printf 'What was staged for a commit is in %s\n\n' "$staged"
        stage_working_files "$1" "$folder/working" &&
            GIT_INDEX_FILE="$folder/working" run_git_in "$1" diff --cached --binary --no-ext-diff --no-textconv HEAD
    } > "$file" || status=1
    rm -rf -- "$folder"
    [ "$status" -eq 0 ] && printf '%s\n' "$file"
}

# Writes what is staged in the copy as a patch, when some files hold something else by now. A file in a conflict has
# nothing staged: what it conflicts with is in commits, and the file itself is with the loose files.
#   keep_staged_changes <copy> <path for a copy of the index> <patch>
keep_staged_changes() {
    local index
    rm -f -- "$3"
    index=$(run_git_in "$1" rev-parse --absolute-git-dir)/index
    [ -f "$index" ] || return 0
    cp -p "$index" "$2" || return 1
    ! GIT_INDEX_FILE="$2" run_git_in "$1" diff --quiet --no-ext-diff --no-textconv --diff-filter=u || return 0
    GIT_INDEX_FILE="$2" run_git_in "$1" diff --cached --binary --no-ext-diff --no-textconv --diff-filter=u HEAD > "$3" ||
        return 1
    [ -s "$3" ] || rm -f -- "$3"
}

# Removes the patches of copies that were removed long ago: remove_old_changes <folder of the patches>
remove_old_changes() {
    [ ! -d "$1" ] || find "$1" -name '*.patch' -type f -mtime "+$CHANGES_DAYS" -exec rm -f -- {} +
}
