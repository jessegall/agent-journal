# Brings the repository SOURCE up to its remote and prints the newest commit of the branch it stands on, and that the
# remote could not be read when that went wrong. Sourced by prepare.sh.

# The branch at its remote once that holds everything the repository has, or else the commit the repository stands on. The
# branch and the files of the repository stay as they are.
print_newest() {
    local branch remote
    branch=$(git -C "$SOURCE" branch --show-current)
    remote="refs/remotes/origin/$branch"
    [ -z "$branch" ] || fetch_branch "$branch" || print_unread_remote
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
    fetch_branch "$branch" || print_unread_remote
    git -C "$SOURCE" rev-parse --verify --quiet "refs/remotes/origin/$branch" > /dev/null || return 0
    git -C "$SOURCE" merge --quiet --ff-only "refs/remotes/origin/$branch" > /dev/null 2>&1 ||
        echo "The folder has work of its own, so it stays on its commit." >&2
}

# Says that the commits of the repository may be old, as its remote could not be read.
print_unread_remote() {
    echo 'unread-remote'
    echo "The remote of the repository could not be read, so newer commits may be missing." >&2
}

# Reads the branch from the remote, through the journal where the settings in GIT_CONFIG_* say so, which signs in itself.
# No login is asked for or used here.
fetch_branch() {
    local address
    address=$(git -C "$SOURCE" config --get remote.origin.url) || return 0
    case "$address" in https://*) ;; *) return 0 ;; esac
    GIT_TERMINAL_PROMPT=0 timeout "${FETCH_SECONDS:-60}" git -C "$SOURCE" -c credential.helper= -c gc.auto=0 \
        fetch --quiet --no-tags "$address" "+refs/heads/$1:refs/remotes/origin/$1"
}
