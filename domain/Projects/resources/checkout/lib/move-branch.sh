# Moves a branch a step forward from the commit the caller expects, and prints one line: move <what happened>.
# Sourced by prepare.sh, and sent as it is to a user's machine that has a linked folder.

# The branch, in the folder: <folder> <branch> <expected commit> <new commit>
move_branch() {
    local folder=$1 branch=$2 expected to current
    git_in "$folder" rev-parse --git-dir > /dev/null 2>&1 || { echo 'move failed'; return 0; }
    git check-ref-format "refs/heads/$branch" || { echo 'move failed'; return 0; }
    current=$(print_commit "$folder" "refs/heads/$branch") || { echo 'move changed'; return 0; }
    to=$(print_commit "$folder" "$4") || { echo 'move not-forward'; return 0; }
    [ "$current" != "$to" ] || { echo 'move moved'; return 0; }
    expected=$(print_commit "$folder" "$3") && [ "$current" = "$expected" ] || { echo 'move changed'; return 0; }
    git_in "$folder" merge-base --is-ancestor "$expected" "$to" || { echo 'move not-forward'; return 0; }
    if is_checked_out_here "$folder" "$branch"; then
        move_with_files "$folder" "$branch" "$expected" "$to"
    elif git_in "$folder" worktree list --porcelain | grep -qxF "branch refs/heads/$branch"; then
        echo 'move elsewhere'
    else
        move_reference "$folder" "$branch" "$expected" "$to" || { echo 'move changed'; return 0; }
        echo 'move moved'
    fi
}

# Git in the folder, without the hooks of the repository: git_in <folder> <arguments>
git_in() {
    local folder=$1
    shift
    git -c core.hooksPath=/dev/null -c gc.auto=0 -c user.name=Journal -c user.email=journal@localhost -C "$folder" "$@"
}

print_commit() {
    git_in "$1" rev-parse --verify --quiet --end-of-options "$2^{commit}"
}

is_checked_out_here() {
    [ "$(git_in "$1" rev-parse --is-inside-work-tree)" = true ] &&
        [ "$(git_in "$1" symbolic-ref --quiet HEAD)" = "refs/heads/$2" ]
}

# Moves only while the branch still stands on the expected commit: <folder> <branch> <expected commit> <new commit>
move_reference() {
    git_in "$1" update-ref -m 'journal: move forward' "refs/heads/$2" "$4" "$3" 2> /dev/null
}

# Takes the files along as a merge that only goes forward does: what is not committed stays, and where it is in the way,
# an ignored file too, nothing moves: <folder> <branch> <expected commit> <new commit>
move_with_files() {
    if git_in "$1" merge --quiet --ff-only --no-autostash --no-overwrite-ignore "$4" > /dev/null 2>&1; then
        echo 'move moved'
    elif [ "$(print_commit "$1" "refs/heads/$2")" = "$3" ]; then
        echo 'move loose'
    else
        echo 'move changed'
    fi
}
