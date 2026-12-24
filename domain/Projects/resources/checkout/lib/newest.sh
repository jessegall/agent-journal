# Brings the repository SOURCE up to its remote and prints the newest commit of the branch it stands on. Sourced by
# prepare.sh.

# The branch at its remote once that holds everything the repository has, or else the commit the repository stands on. The
# branch and the files of the repository stay as they are.
print_newest() {
    local branch remote
    branch=$(git -C "$SOURCE" branch --show-current)
    remote="refs/remotes/origin/$branch"
    [ -z "$branch" ] || fetch_branch "$branch" || echo "The remote of the repository gave no newer commits." >&2
    if [ -n "$branch" ] && git -C "$SOURCE" merge-base --is-ancestor HEAD "$remote" 2> /dev/null; then
        echo "commit $(git -C "$SOURCE" rev-parse "$remote")"
    else
        echo "commit $(git -C "$SOURCE" rev-parse --verify --quiet HEAD || true)"
    fi
    echo "branch $branch"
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
