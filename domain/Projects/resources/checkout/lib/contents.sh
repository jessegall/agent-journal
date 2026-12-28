# Prints what a folder holds that is nowhere else: its changed files, its commits, its stash, and a fingerprint of it all.
# Sourced by prepare.sh.

# One line per changed, staged or new file of the folder, taking no lock; nothing for a folder without Git.
print_changes() {
    local line
    print_status "$1" 2>/dev/null | while IFS= read -r line; do
        echo "changed ${line#???}"
    done
}

# The status of Git, one path per line as it is written on disk, a renamed file as a new one and a deleted one.
print_status() {
    local folder=$1
    shift
    git --no-optional-locks -C "$folder" status --porcelain -z --no-renames "$@" | tr '\0' '\n'
}

# Every file, commit and stash that is only in the folder, one per line: staged, changed, new and ignored files, the
# commits of this and other branches, the stash, and commits only the reflog still lists. Every file is new in a folder
# without Git.
print_contents() {
    print_closed_folders "$1"
    if ! git -C "$1" rev-parse --git-dir > /dev/null 2>&1; then
        (cd "$1" && find . -type f 2>/dev/null | sort | while IFS= read -r path; do print_file new "${path#./}"; done)
        return 0
    fi
    print_file_states "$1"
    ! is_linked_worktree "$1" || return 0
    print_branch_commits "$1"
    print_side_branches "$1"
    git -C "$1" stash list --format='stash 0 %gd %s'
    print_reflog_commits "$1"
}

# A staged, changed, new or ignored file, from its two letters of git status.
print_file_states() {
    local line state path
    print_status "$1" --untracked-files=all --ignored=matching 2>/dev/null | while IFS= read -r line; do
        state=${line%"${line#??}"}
        path=${line#???}
        case "$state" in
            '??') (cd "$1" && print_files new "$path") ;;
            '!!') (cd "$1" && print_files ignored "$path") ;;
            *)
                [ "${state%?}" = ' ' ] || echo "staged 0 $path"
                [ "${state#?}" = ' ' ] || echo "changed 0 $path"
                ;;
        esac
    done
}

# Each file of a path Git names, one by one when it names a whole folder.
print_files() {
    local file
    if [ -d "$2" ]; then
        find "$2" -type f 2>/dev/null | sort | while IFS= read -r file; do print_file "$1" "$file"; done
    else
        print_file "$1" "$2"
    fi
}

# Each folder that may not be read, such as one a container of an agent made as another user: nobody can say what it
# holds, so it is named itself.
print_closed_folders() {
    local folder
    (cd "$1" && find . -type d 2>/dev/null | sort | while IFS= read -r folder; do
        { [ -r "$folder" ] && [ -x "$folder" ]; } || echo "new 0 ${folder#./}/"
    done)
}

# A file with its size in bytes.
print_file() {
    echo "$1 $(stat -c %s "$2") $2"
}

# The current branch with the number of its commits no remote has; in a separate copy, those made since it was made.
print_branch_commits() {
    local count
    count=$(git -C "$1" rev-list --count HEAD --not --remotes --glob='refs/journal/*' 2>/dev/null || echo 0)
    [ "$count" = 0 ] || echo "commits $count $(git -C "$1" branch --show-current)"
}

# Each other branch with the number of its commits the current one does not have.
print_side_branches() {
    local branch count
    git -C "$1" for-each-ref refs/heads --format='%(refname:short)' | while IFS= read -r branch; do
        count=$(git -C "$1" rev-list --count "HEAD..$branch" 2>/dev/null || echo 0)
        [ "$count" = 0 ] || echo "side $count $branch"
    done
}

# Each commit that no branch, tag or stash holds any more, which only the reflog still lists.
print_reflog_commits() {
    local commit
    git -C "$1" rev-list --reflog --not --all 2>/dev/null | while IFS= read -r commit; do
        echo "reflog 0 $(git -C "$1" log -1 --format='%h %s' "$commit")"
    done
}

# Whether the folder is a worktree that shares another folder's repository, whose branches, stash and reflog stay there.
is_linked_worktree() {
    local folder common
    folder=$(git -C "$1" rev-parse --absolute-git-dir 2>/dev/null) || return 1
    common=$(git -C "$1" rev-parse --path-format=absolute --git-common-dir) || return 1
    [ "$folder" != "$common" ]
}

print_fingerprint() {
    print_identity "$1" | sha256sum | cut -d ' ' -f 1
}

# All that makes the folder what it is, for its fingerprint: the refs, the stash, the commits only the reflog lists and
# the staged files by what they hold, and every other file by its mode and content.
print_identity() {
    if is_linked_worktree "$1"; then
        git -C "$1" rev-parse --verify --quiet HEAD || true
        git -C "$1" ls-files --stage
        (cd "$1" && git ls-files -z --modified --others 2>/dev/null | print_file_identities)
    elif git -C "$1" rev-parse --git-dir > /dev/null 2>&1; then
        git -C "$1" for-each-ref
        git -C "$1" rev-parse --verify --quiet HEAD || true
        git -C "$1" stash list --format=%H
        git -C "$1" rev-list --reflog --not --all 2>/dev/null || true
        git -C "$1" ls-files --stage
        (cd "$1" && git ls-files -z --modified --others 2>/dev/null | print_file_identities)
    else
        (cd "$1" && find . ! -type d -print0 2>/dev/null | print_file_identities)
    fi
}

# The mode, the content and for a link the target of each file whose path is given, ended by a zero byte; a path that
# ends in a slash is a repository of its folder, whose files are read too.
print_file_identities() {
    local path list
    list=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX")
    tr '\0' '\n' | sort -u | while IFS= read -r path; do
        case "$path" in
            */) find "$path" ! -type d -print0 2>/dev/null | tr '\0' '\n' | sort ;;
            *) printf '%s\n' "$path" ;;
        esac
    done | tr '\n' '\0' > "$list"
    xargs -0 -r stat -c '%f %N' < "$list" 2>/dev/null || true
    xargs -0 -r sha256sum < "$list" 2>/dev/null || true
    rm -f "$list"
}
