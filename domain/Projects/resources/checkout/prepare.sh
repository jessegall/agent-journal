#!/bin/sh
# Reads the commit and branch of SOURCE (MODE read), or makes a separate copy of it in COPY on a branch of its own named from
# BRANCH (MODE copy). Prints "commit <commit>" and "branch <branch>"; exits 3 for a folder without Git, 4 for no commit.
set -eu

main() {
    local folder
    case "${MODE:-read}" in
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

# The commit and branch of the folder; both empty for a folder without Git or without a commit.
print_state() {
    echo "commit $(git -C "$1" rev-parse --verify --quiet HEAD 2>/dev/null || true)"
    echo "branch $(git -C "$1" branch --show-current 2>/dev/null || true)"
}

main "$@"
