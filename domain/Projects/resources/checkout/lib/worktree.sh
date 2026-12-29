# Adds, reads, checks and unregisters the worktree SOURCE of the repository at COMMON on BRANCH. Sourced by prepare.sh,
# whose copy_checkout_guides it uses, with copy-state.sh and clean-copy.sh.

# A worktree of the repository in the empty SOURCE on BRANCH at BASE, locked so no prune removes it; one added before
# gets the files it lacks and is checked.
add_worktree() {
    local contents entry
    git --git-dir="$COMMON" cat-file -e "$BASE^{commit}" 2>/dev/null || exit 4
    if [ ! -f "$SOURCE/.git" ]; then
        contents=$(ls -A "$SOURCE") || exit 5
        [ -z "$contents" ] || exit 5
        git --git-dir="$COMMON" worktree add --quiet --no-checkout \
            --lock --reason "$LOCK_REASON" -b "$BRANCH" "$SOURCE" "$BASE" || exit 5
        in_turn remember_base
    fi
    entry=$(git -C "$SOURCE" rev-parse --absolute-git-dir) && fill_worktree "$entry" || exit 5
    copy_checkout_guides "$(dirname "$COMMON")" "$SOURCE"
    # After the files of the commit, so no clean copy ever holds them.
    [ -z "${EXTRA_FILES:-}" ] || copy_extra_files "$EXTRA_FOLDER" "$SOURCE" "$EXTRA_FILES"
    verify_worktree
}

# Writes down which branch the worktree came from, so a hook can count what it misses: the one at the remote when that
# holds BASE, else the one the repository stands on.
remember_base() {
    local branch base
    branch=$(git --git-dir="$COMMON" symbolic-ref --quiet --short HEAD) || return 0
    base="origin/$branch"
    git --git-dir="$COMMON" merge-base --is-ancestor "$BASE" "refs/remotes/$base" 2> /dev/null || base=$branch
    git --git-dir="$COMMON" config "branch.$BRANCH.journalBase" "$base" || return 0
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

# What only the worktree holds: a line for each loose file and for each commit that is merged nowhere.
print_worktree_state() {
    read_copy "$SOURCE" "$BRANCH" || exit 5
    [ -z "$COPY_FILES" ] || printf '%s\n' "$COPY_FILES" | sed 's/^/loose /'
    [ -z "$COPY_COMMITS" ] || printf '%s\n' "$COPY_COMMITS" | sed 's/^/unmerged /'
}

# Takes the worktree's folder entry out of the repository once the fingerprint AGREED proves it holds only what its owner
# agreed to lose. Its loose files stay as a patch for a while, and its branch while it has commits that are merged
# nowhere. An entry an earlier try took out is done.
unregister_worktree() {
    local entry
    [ -f "$SOURCE/.git" ] || return 0
    entry=$(sed -n 's/^gitdir: //p' "$SOURCE/.git")
    [ -d "$entry" ] || return 0
    verify_worktree
    [ "$(print_fingerprint "$SOURCE")" = "$AGREED" ] || exit 6
    read_copy "$SOURCE" "$BRANCH" && keep_changes "$SOURCE" "$BRANCH" "$COMMON/journal-changes" > /dev/null || exit 5
    entry=$(git -C "$SOURCE" rev-parse --absolute-git-dir)
    rm -r "$entry"
    [ -n "$COPY_COMMITS" ] || git --git-dir="$COMMON" branch --quiet -D "$BRANCH" || true
    remove_old_changes "$COMMON/journal-changes"
}
