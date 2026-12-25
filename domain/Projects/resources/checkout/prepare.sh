#!/bin/sh
# Works on the repository SOURCE as MODE says: read or newest (commit and branch), forward (to its newest commit), copy (to
# COPY), worktree, verify, unregister, unmerged (worktree SOURCE of COMMON on BRANCH), status (changed files), contents (what
# is lost with it), size (bytes) or fetch (commits of REMOTE, by fetch.sh). Exits 3 no Git, 4 no commit, 5 refused worktree.
set -eu

# The ref that marks the commit a separate copy was made at.
COPY_START=refs/journal/start

# Where a worktree's repository is seen, the same in every container that sees the worktree.
COMMON=${COMMON:-/projects/common/.git}

. "$(dirname "$0")/lib/agent-guides.sh"
. "$(dirname "$0")/lib/contents.sh"
. "$(dirname "$0")/lib/copy-state.sh"
. "$(dirname "$0")/lib/newest.sh"
. "$(dirname "$0")/lib/worktree.sh"

main() {
    local folder
    [ "$(id -u)" = "${AGENT_OWNER%:*}" ] || go_on_as_agent
    if [ "${MODE:-read}" = fetch ]; then
        exec "$(dirname "$0")/fetch.sh"
    fi
    turn_off_repository_hooks
    case "${MODE:-read}" in
        status)
            print_changes "$SOURCE"
            return 0
            ;;
        contents)
            print_contents "$SOURCE"
            echo "fingerprint $(print_identity "$SOURCE" | sha256sum | cut -d ' ' -f 1)"
            return 0
            ;;
        size)
            echo "size $(print_copy_size "$SOURCE")"
            return 0
            ;;
        newest)
            require_commit "$SOURCE"
            print_newest
            return 0
            ;;
        forward)
            move_to_newest
            folder=$SOURCE
            ;;
        copy)
            require_commit "$SOURCE"
            make_copy
            folder=$COPY
            ;;
        worktree)
            add_worktree
            folder=$SOURCE
            ;;
        verify)
            verify_worktree
            folder=$SOURCE
            ;;
        unmerged)
            verify_worktree
            print_worktree_state
            return 0
            ;;
        unregister)
            unregister_worktree
            exit 0
            ;;
        *) folder=$SOURCE ;;
    esac
    print_state "$folder"
}

# The repositories are written by agents and their settings can name programs, so Git only works here as the agents' own
# user. That user first gets the volume the copy or the worktree is made in.
go_on_as_agent() {
    case "${MODE:-read}" in
        copy) chown "$AGENT_OWNER" "$COPY" ;;
        worktree) [ -f "$SOURCE/.git" ] || chown "$AGENT_OWNER" "$SOURCE" ;;
    esac
    HOME=/tmp exec setpriv --reuid="${AGENT_OWNER%:*}" --regid="${AGENT_OWNER#*:}" --clear-groups "$0"
}

# What a repository's settings would run: a watcher of its files and its hooks. These go after the settings the journal
# gives, so they always hold.
turn_off_repository_hooks() {
    local count=${GIT_CONFIG_COUNT:-0}
    export "GIT_CONFIG_KEY_$count=core.fsmonitor" "GIT_CONFIG_VALUE_$count=false"
    count=$((count + 1))
    export "GIT_CONFIG_KEY_$count=core.hooksPath" "GIT_CONFIG_VALUE_$count=/dev/null"
    export GIT_CONFIG_COUNT=$((count + 1))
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
        git -C "$COPY" update-ref "$COPY_START" HEAD
    fi
    copy_checkout_guides "$SOURCE" "$COPY"
}

# Copies the instructions and skills the drivers declared for this checkout.
copy_checkout_guides() {
    copy_agent_guides "$1" "$2" "${PROJECT_GUIDES:-}" checkout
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
