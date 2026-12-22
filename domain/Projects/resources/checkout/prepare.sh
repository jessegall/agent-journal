#!/bin/sh
# Reads the commit and branch of SOURCE (read), copies it to COPY on a branch from BRANCH (copy), adds, checks or
# unregisters the worktree SOURCE of the repository at COMMON on BRANCH (worktree, verify, unregister), prints its
# changed files (status) or what would be lost with it (contents). Exits 3 no Git, 4 no commit, 5 refused worktree.
set -eu

# The ref that marks the commit a separate copy was made at.
COPY_START=refs/journal/start

# Where a worktree's repository is seen, the same in every container that sees the worktree.
COMMON=${COMMON:-/projects/common/.git}

main() {
    local folder
    [ "$(id -u)" = "${AGENT_OWNER%:*}" ] || go_on_as_agent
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

# What a repository's settings would run: a watcher of its files and its hooks.
turn_off_repository_hooks() {
    export GIT_CONFIG_COUNT=2 GIT_CONFIG_KEY_0=core.fsmonitor GIT_CONFIG_VALUE_0=false
    export GIT_CONFIG_KEY_1=core.hooksPath GIT_CONFIG_VALUE_1=/dev/null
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
    copy_agent_guides "$SOURCE" "$COPY"
}

# The project's instructions and skills for agents that git leaves out (AGENTS.md that CLAUDE.md names, and the folders
# .claude, .agents and .codex), but not the worktrees, the local approvals or locks of this computer; a worktree or copy
# lacks them otherwise, and its agent would work without the user's instructions.
copy_agent_guides() {
    local item
    for item in AGENTS.md CLAUDE.md CLAUDE.local.md .agents .codex; do
        copy_missing "$1" "$item" "$2"
    done
    [ -d "$1/.claude" ] || return 0
    mkdir -p "$2/.claude"
    for item in "$1"/.claude/*; do
        case "${item##*/}" in
            worktrees | settings.local.json | *.lock) ;;
            *) copy_missing "$1" ".claude/${item##*/}" "$2" ;;
        esac
    done
    remove_journal_skills "$2"
}

# Takes the skill folders named journal-* out of the copy, which an earlier journal left in the project: the journal owns
# that prefix and gives each agent its own skills, so an old copy never shows beside them.
remove_journal_skills() {
    rm -rf "$1"/.claude/skills/journal-* "$1"/.agents/skills/journal-*
}

# Copies a file or folder of the project that git ignores to where none stands yet; one git does not ignore is the user's
# own work, which an agent could commit.
copy_missing() {
    if [ -e "$1/$2" ] && [ ! -e "$3/$2" ] && git -C "$1" check-ignore -q "$2"; then
        cp -R "$1/$2" "$3/$2"
    fi
}

# A worktree of the repository in the empty SOURCE on BRANCH at BASE, locked so no prune removes it; one added before
# is only checked.
add_worktree() {
    local contents
    git --git-dir="$COMMON" cat-file -e "$BASE^{commit}" 2>/dev/null || exit 4
    if [ ! -f "$SOURCE/.git" ]; then
        contents=$(ls -A "$SOURCE") || exit 5
        [ -z "$contents" ] || exit 5
        git --git-dir="$COMMON" worktree add --quiet \
            --lock --reason "$LOCK_REASON" -b "$BRANCH" "$SOURCE" "$BASE" || exit 5
    fi
    copy_agent_guides "$(dirname "$COMMON")" "$SOURCE"
    verify_worktree
}

# Exits 5 unless SOURCE is the locked worktree of the repository at COMMON on BRANCH, still at BASE until it commits.
verify_worktree() {
    local common entry branch
    [ -d "$COMMON" ] && [ ! -L "$COMMON" ] || exit 5
    common=$(git -C "$SOURCE" rev-parse --path-format=absolute --git-common-dir) || exit 5
    [ "$common" = "$COMMON" ] || exit 5
    entry=$(git -C "$SOURCE" rev-parse --absolute-git-dir) || exit 5
    case "$entry" in
        "$COMMON"/worktrees/*) ;;
        *) exit 5 ;;
    esac
    [ "$(cat "$entry/gitdir")" = "$SOURCE/.git" ] || exit 5
    [ "$(cat "$entry/locked")" = "$LOCK_REASON" ] || exit 5
    branch=$(git -C "$SOURCE" symbolic-ref HEAD) || exit 5
    [ "$branch" = "refs/heads/$BRANCH" ] || exit 5
    [ -z "${BASE:-}" ] || git -C "$SOURCE" merge-base --is-ancestor "$BASE" HEAD || exit 5
}

# Takes the worktree's folder entry out of the repository once it is proved to be this worktree; its branch stays. An entry
# already gone, after an earlier try, is done.
unregister_worktree() {
    local entry
    [ -f "$SOURCE/.git" ] || return 0
    entry=$(sed -n 's/^gitdir: //p' "$SOURCE/.git")
    [ -d "$entry" ] || return 0
    verify_worktree
    entry=$(git -C "$SOURCE" rev-parse --absolute-git-dir)
    rm -r "$entry"
}

# Whether the folder is a worktree that shares another folder's repository, whose branches, stash and reflog stay there.
is_linked_worktree() {
    local folder common
    folder=$(git -C "$1" rev-parse --absolute-git-dir 2>/dev/null) || return 1
    common=$(git -C "$1" rev-parse --path-format=absolute --git-common-dir) || return 1
    [ "$folder" != "$common" ]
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
    if ! git -C "$1" rev-parse --git-dir > /dev/null 2>&1; then
        (cd "$1" && find . -type f | sort | while IFS= read -r path; do print_file new "${path#./}"; done)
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
    print_status "$1" --untracked-files=all --ignored=matching | while IFS= read -r line; do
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

# All that makes the folder what it is, for its fingerprint: the refs, the stash, the commits only the reflog lists and
# the staged files by what they hold, and every other file by its mode and content.
print_identity() {
    if is_linked_worktree "$1"; then
        git -C "$1" rev-parse --verify --quiet HEAD || true
        git -C "$1" ls-files --stage
        (cd "$1" && git ls-files -z --modified --others | print_file_identities)
    elif git -C "$1" rev-parse --git-dir > /dev/null 2>&1; then
        git -C "$1" for-each-ref
        git -C "$1" rev-parse --verify --quiet HEAD || true
        git -C "$1" stash list --format=%H
        git -C "$1" rev-list --reflog --not --all 2>/dev/null || true
        git -C "$1" ls-files --stage
        (cd "$1" && git ls-files -z --modified --others | print_file_identities)
    else
        (cd "$1" && find . ! -type d -print0 | print_file_identities)
    fi
}

# The mode, the content and for a link the target of each file whose path is given, ended by a zero byte; a path that
# ends in a slash is a repository of its folder, whose files are read too.
print_file_identities() {
    local path list
    list=$(mktemp)
    tr '\0' '\n' | sort -u | while IFS= read -r path; do
        case "$path" in
            */) find "$path" ! -type d -print0 | tr '\0' '\n' | sort ;;
            *) printf '%s\n' "$path" ;;
        esac
    done | tr '\n' '\0' > "$list"
    xargs -0 -r stat -c '%f %N' < "$list" 2>/dev/null || true
    xargs -0 -r sha256sum < "$list" 2>/dev/null || true
    rm -f "$list"
}

# The commit and branch of the folder; both empty for a folder without Git or without a commit.
print_state() {
    echo "commit $(git -C "$1" rev-parse --verify --quiet HEAD 2>/dev/null || true)"
    echo "branch $(git -C "$1" branch --show-current 2>/dev/null || true)"
}

main "$@"
