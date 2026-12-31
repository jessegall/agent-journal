#!/bin/sh
# Works on the repository SOURCE as MODE says; main below names each mode with what it reads from the environment. Exits
# 3 without Git, 4 without a commit, 5 for a refused worktree and 6 when it holds something else than AGREED.
set -eu

# The ref that marks the commit a separate copy was made at.
COPY_START=refs/journal/start

# Git writes who made a branch. Without a name it looks up that of the machine, and waits seconds where there is no network.
export GIT_COMMITTER_NAME=Journal GIT_COMMITTER_EMAIL=journal@localhost

# Where a worktree's repository is seen, the same in every container that sees the worktree.
COMMON=${COMMON:-/projects/common/.git}

. "$(dirname "$0")/lib/agent-guides.sh"
. "$(dirname "$0")/lib/clean-copy.sh"
. "$(dirname "$0")/lib/contents.sh"
. "$(dirname "$0")/lib/copy-state.sh"
. "$(dirname "$0")/lib/extra-files.sh"
. "$(dirname "$0")/lib/git-settings.sh"
. "$(dirname "$0")/lib/move-branch.sh"
. "$(dirname "$0")/lib/newest.sh"
. "$(dirname "$0")/lib/plain-settings.sh"
. "$(dirname "$0")/lib/worktree.sh"

main() {
    local folder
    [ "$(id -u)" = "${AGENT_OWNER%:*}" ] || go_on_as_agent
    if [ "${MODE:-read}" = fetch ]; then
        exec "$(dirname "$0")/fetch.sh"
    fi
    turn_off_repository_commands
    case "${MODE:-read}" in
        status)
            print_changes "$SOURCE"
            return 0
            ;;
        contents)
            print_contents "$SOURCE"
            echo "fingerprint $(print_fingerprint "$SOURCE")"
            return 0
            ;;
        left)
            verify_worktree
            print_worktree_state
            print_contents "$SOURCE"
            echo "fingerprint $(print_fingerprint "$SOURCE")"
            return 0
            ;;
        size)
            echo "size $(print_copy_size "$SOURCE")"
            return 0
            ;;
        move)
            move_branch "$SOURCE" "$BRANCH" "$FROM" "$TO"
            return 0
            ;;
        holds)
            git -C "$SOURCE" cat-file -e "$COMMIT^{commit}" 2> /dev/null || exit 4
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
        settings)
            in_turn lay_out_git_settings
            return 0
            ;;
        worktree)
            add_worktree
            in_turn lay_out_git_settings
            echo "size $(print_copy_size "$SOURCE")"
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

# Does the work while no other start changes the settings of the repository, or after ten seconds all the same.
in_turn() {
    local repository
    repository=$(find_shared_repository) || return 0
    (flock -w 10 9 || :; "$@") 9> "$repository/journal.lock"
}

# The repositories are written by agents and their settings can name programs, so Git only works here as the agents' own
# user. That user first gets the volume the copy or the worktree is made in.
go_on_as_agent() {
    case "${MODE:-read}" in
        copy) chown "$AGENT_OWNER" "$COPY" ;;
        worktree)
            [ -z "${CLEAN:-}" ] || chown "$AGENT_OWNER" "$CLEAN"
            [ -f "$SOURCE/.git" ] || chown "$AGENT_OWNER" "$SOURCE"
            ;;
    esac
    HOME=/tmp exec setpriv --reuid="${AGENT_OWNER%:*}" --regid="${AGENT_OWNER#*:}" --clear-groups "$0"
}

# What the settings of the repository would run: a watcher of its files, its hooks, what cleans up, and the filters its files
# go through. What is set here goes after those settings, so it always holds.
turn_off_repository_commands() {
    local repository names name
    set_git_option core.fsmonitor false
    set_git_option core.hooksPath /dev/null
    set_git_option core.alternateRefsCommand true
    set_git_option gc.auto 0
    set_git_option maintenance.auto false
    # The files of a worktree may come from a clean copy: their size and time are those Git wrote, their place on disk
    # not.
    set_git_option core.checkStat minimal
    repository=$(find_shared_repository) || return 0
    names=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX")
    git --git-dir="$repository" config --includes --name-only --null --list 2> /dev/null | tr '\0' '\n' |
        grep -E '^filter\..*\.(clean|smudge|process|required)$' | sort -u > "$names" || :
    while IFS= read -r name; do
        case "$name" in *.required) set_git_option "$name" false ;; *) set_git_option "$name" '' ;; esac
    done < "$names"
    rm -f "$names"
}

set_git_option() {
    local count=${GIT_CONFIG_COUNT:-0}
    export "GIT_CONFIG_KEY_$count=$1" "GIT_CONFIG_VALUE_$count=$2"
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
    [ -z "${EXTRA_FILES:-}" ] || copy_extra_files "$SOURCE" "$COPY" "$EXTRA_FILES"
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
