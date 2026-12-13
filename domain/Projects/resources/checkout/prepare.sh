#!/bin/sh
# Reads the commit and branch of SOURCE (MODE read), makes a separate copy of it in COPY on a branch named from BRANCH (MODE
# copy), prints "changed <path>" per changed file of SOURCE (MODE status), or prints what would be lost with SOURCE (MODE
# contents). Exits 3 for no Git, 4 for no commit.
set -eu

main() {
    local folder
    case "${MODE:-read}" in
        status)
            print_changes "$SOURCE"
            return 0
            ;;
        contents)
            print_contents "$SOURCE"
            return 0
            ;;
        copy)
            require_commit "$SOURCE"
            make_copy
            folder=$COPY
            ;;
        *) folder=$SOURCE ;;
    esac
    print_state "$folder"
}

# A separate copy needs a repository with at least one commit.
require_commit() {
    git -C "$1" rev-parse --git-dir > /dev/null 2>&1 || exit 3
    git -C "$1" rev-parse --verify --quiet HEAD > /dev/null || exit 4
}

# A full clone that shares no objects with the original and keeps no address of it; a copy made before is kept.
make_copy() {
    if [ ! -d "$COPY/.git" ]; then
        git clone --quiet --no-hardlinks "$SOURCE" "$COPY"
        git -C "$COPY" remote remove origin
        git -C "$COPY" checkout --quiet -b "$(free_branch)"
    fi
    chown -R "$AGENT_OWNER" "$COPY"
}

# The branch name from BRANCH, with a number behind it when the original has that branch already.
free_branch() {
    local name=$BRANCH number=2
    while git -C "$SOURCE" show-ref --verify --quiet "refs/heads/$name"; do
        name="$BRANCH-$number"
        number=$((number + 1))
    done
    printf '%s' "$name"
}

# One line per changed, staged or new file of the folder, taking no lock; nothing for a folder without Git.
print_changes() {
    local line
    git --no-optional-locks -C "$1" status --porcelain 2>/dev/null | while IFS= read -r line; do
        echo "changed ${line#???}"
    done
}

# Every file, commit and stash that is only in the folder, one per line: staged, changed, new and ignored files, the
# commits of other branches, the stash, and commits only the reflog still lists. Every file is new in a folder without Git.
print_contents() {
    if ! git -C "$1" rev-parse --git-dir > /dev/null 2>&1; then
        (cd "$1" && find . -type f | sort | while IFS= read -r path; do print_file new "${path#./}"; done)
        return 0
    fi
    print_file_states "$1"
    print_side_branches "$1"
    git -C "$1" stash list --format='stash 0 %gd %s'
    print_reflog_commits "$1"
}

# A staged, changed, new or ignored file, from its two letters of git status.
print_file_states() {
    local line state path
    git --no-optional-locks -C "$1" status --porcelain --untracked-files=all --ignored=matching | while IFS= read -r line; do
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
        find "$2" -type f | sort | while IFS= read -r file; do print_file "$1" "$file"; done
    else
        print_file "$1" "$2"
    fi
}

# A file with its size in bytes.
print_file() {
    echo "$1 $(stat -c %s "$2") $2"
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

# The commit and branch of the folder; both empty for a folder without Git or without a commit.
print_state() {
    echo "commit $(git -C "$1" rev-parse --verify --quiet HEAD 2>/dev/null || true)"
    echo "branch $(git -C "$1" branch --show-current 2>/dev/null || true)"
}

main "$@"
