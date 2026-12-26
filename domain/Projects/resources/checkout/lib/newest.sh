# Brings the repository SOURCE up to what was fetched of its remote (fetch.sh) and prints the newest commit of the branch it
# stands on. Sourced by prepare.sh.

# The branch at its remote once that holds everything the repository has, or else the commit the repository stands on. The
# branch and the files of the repository stay as they are.
print_newest() {
    local branch remote
    branch=$(git -C "$SOURCE" branch --show-current)
    remote="refs/remotes/origin/$branch"
    [ -z "$branch" ] || pull_fetched_commits "$branch"
    if [ -n "$branch" ] && git -C "$SOURCE" merge-base --is-ancestor HEAD "$remote" 2> /dev/null; then
        echo "commit $(git -C "$SOURCE" rev-parse "$remote")"
    else
        echo "commit $(git -C "$SOURCE" rev-parse --verify --quiet HEAD || true)"
    fi
    echo "branch $branch"
}

# Moves the branch SOURCE stands on, with its files, to the newest commit of its remote. A folder with changed files or
# commits of its own stays as it is, and so does one with a new file the newest commit has too.
move_to_newest() {
    local branch
    git -C "$SOURCE" rev-parse --verify --quiet HEAD > /dev/null 2>&1 || return 0
    branch=$(git -C "$SOURCE" branch --show-current)
    [ -n "$branch" ] && [ -z "$(git -C "$SOURCE" status --porcelain --untracked-files=no)" ] || return 0
    pull_fetched_commits "$branch"
    git -C "$SOURCE" rev-parse --verify --quiet "refs/remotes/origin/$branch" > /dev/null || return 0
    git -C "$SOURCE" merge --quiet --ff-only "refs/remotes/origin/$branch" > /dev/null 2>&1 ||
        echo "The folder has work of its own, so it stays on its commit." >&2
}

# Takes the commits that were fetched for the branch, which stand in the file BUNDLE without a remote or a key. The folder
# may be written by an agent, so no login ever comes near Git here. Another start may write the same commit at this moment,
# and then only one of the two succeeds.
pull_fetched_commits() {
    [ -s "${BUNDLE:-}" ] || return 0
    git -C "$SOURCE" -c gc.auto=0 fetch --quiet --no-tags "$BUNDLE" "+refs/heads/$1:refs/remotes/origin/$1" ||
        is_at_fetched_commit "$1" || echo 'unread-remote'
}

is_at_fetched_commit() {
    local commit
    commit=$(git -C "$SOURCE" rev-parse --verify --quiet "refs/remotes/origin/$1") &&
        [ "$(git bundle list-heads "$BUNDLE" "refs/heads/$1")" = "$commit refs/heads/$1" ]
}
