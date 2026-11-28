#!/bin/sh
# Gives one agent its own Git worktree of the project root, on branch journal/<environment>/<agent>, from the root's
# committed HEAD resolved once. A receipt next to the checkout records base, branch and checkout before Git adds it, so
# an interrupted preparation finishes only matching work, and a ready worktree is reopened as it is. Nothing is ever
# removed: a mismatch stops with its one word, and every file stays for the owner.
# Prints "ready <base>" on success; otherwise one word and exit 1:
#   not-git, no-commit, unsafe-id, symlink, foreign, collision, missing, busy.
# Usage: workspace-worktree.sh <root> <environment id> <agent id>
set -u

main() {
    local root="$1" environment="$2" agent="$3"
    check_id "$environment"
    check_id "$agent"
    check_root "$root"

    local branch="journal/$environment/$agent"
    local folder="$root/.journal/worktrees/$environment"
    local checkout="$folder/$agent"
    local receipt="$folder/$agent.receipt"

    private_folder "$root/.journal"
    private_folder "$root/.journal/worktrees"
    private_folder "$folder"
    ignore_journal_folder "$root"

    lock "$root"
    trap 'unlock' EXIT
    if [ -e "$receipt" ] || [ -L "$receipt" ]; then
        settle "$root" "$branch" "$checkout" "$receipt" "$agent"
    else
        reserve "$root" "$branch" "$checkout" "$receipt" "$agent"
    fi
}

refuse() {
    echo "$1"
    exit 1
}

git_in() {
    local folder="$1"
    shift
    git -c core.hooksPath=/dev/null -c core.fsmonitor=false -C "$folder" "$@"
}

check_id() {
    case "$1" in '' | *[!A-Za-z0-9]*) refuse unsafe-id ;; esac
}

# The root is a real folder, the top of its own Git repository, with a commit.
check_root() {
    [ -L "$1" ] && refuse symlink
    [ -d "$1" ] || refuse not-git
    [ "$(git_in "$1" rev-parse --show-toplevel 2>/dev/null)" = "$1" ] || refuse not-git
    git_in "$1" rev-parse --verify --quiet 'HEAD^{commit}' >/dev/null || refuse no-commit
}

# A folder of the root's private .journal, made the driver user's alone; a link in its place is never followed.
private_folder() {
    [ -L "$1" ] && refuse symlink
    if [ ! -d "$1" ]; then
        [ -e "$1" ] && refuse collision
        mkdir -m 0700 "$1" || refuse collision
    fi
}

# The private .journal folder stays out of the repository's status.
ignore_journal_folder() {
    local exclude
    exclude="$(git_in "$1" rev-parse --git-path info/exclude)"
    case "$exclude" in /*) ;; *) exclude="$1/$exclude" ;; esac
    [ -L "$exclude" ] && refuse symlink
    mkdir -p "$(dirname "$exclude")"
    grep -qx '/.journal/' "$exclude" 2>/dev/null || echo '/.journal/' >>"$exclude"
}

# One preparation at a time per repository, across every environment that shares its objects.
lock() {
    local common tries=0
    common="$(git_in "$1" rev-parse --git-common-dir)"
    case "$common" in /*) ;; *) common="$1/$common" ;; esac
    LOCK="$common/journal-worktree.lock"
    until mkdir "$LOCK" 2>/dev/null; do
        tries=$((tries + 1))
        [ "$tries" -ge 30 ] && { LOCK=""; refuse busy; }
        sleep 1
    done
}

unlock() {
    [ -n "${LOCK:-}" ] && rmdir "$LOCK" 2>/dev/null
    return 0
}

# A first preparation: the path and the branch are free, the base is resolved once and the receipt is written before
# Git adds the worktree.
reserve() {
    local root="$1" branch="$2" checkout="$3" receipt="$4" agent="$5"
    { [ -e "$checkout" ] || [ -L "$checkout" ]; } && refuse collision
    git_in "$root" show-ref --verify --quiet "refs/heads/$branch" && refuse collision
    local base
    base="$(git_in "$root" rev-parse --verify 'HEAD^{commit}')"
    write_receipt "$receipt" "$agent" "$branch" "$checkout" "$base" reserved
    add_worktree "$root" "$branch" "$checkout" "$base"
    write_receipt "$receipt" "$agent" "$branch" "$checkout" "$base" ready
    echo "ready $base"
}

# A preparation after an earlier one: the receipt must be this agent's, for this branch and checkout. A registered
# checkout on its branch is reopened; a reserved one is finished; anything else stops with the files kept.
settle() {
    local root="$1" branch="$2" checkout="$3" receipt="$4" agent="$5"
    [ -L "$receipt" ] && refuse symlink
    local owner base held_branch held_checkout
    owner="$(field "$receipt" owner)"
    base="$(field "$receipt" base)"
    held_branch="$(field "$receipt" branch)"
    held_checkout="$(field "$receipt" checkout)"
    [ "$owner" = "$agent" ] && [ "$held_branch" = "$branch" ] && [ "$held_checkout" = "$checkout" ] || refuse foreign
    git_in "$root" rev-parse --verify --quiet "$base^{commit}" >/dev/null || refuse foreign

    if [ -L "$checkout" ]; then
        refuse symlink
    fi
    if [ -d "$checkout" ]; then
        is_registered "$root" "$checkout" "$branch" || refuse foreign
        [ "$(git_in "$checkout" rev-parse --show-toplevel 2>/dev/null)" = "$checkout" ] || refuse foreign
        [ "$(git_in "$checkout" symbolic-ref --quiet HEAD)" = "refs/heads/$branch" ] || refuse foreign
        write_receipt "$receipt" "$agent" "$branch" "$checkout" "$base" ready
        echo "ready $base"
        return
    fi
    [ -e "$checkout" ] && refuse collision
    is_listed "$root" "$checkout" && refuse missing
    [ "$(field "$receipt" state)" = reserved ] || refuse missing
    if git_in "$root" show-ref --verify --quiet "refs/heads/$branch"; then
        [ "$(git_in "$root" rev-parse "refs/heads/$branch")" = "$base" ] || refuse foreign
        is_checked_out_anywhere "$root" "$branch" && refuse foreign
        git_in "$root" worktree add --quiet "$checkout" "$branch" >/dev/null 2>&1 || refuse collision
    else
        add_worktree "$root" "$branch" "$checkout" "$base"
    fi
    write_receipt "$receipt" "$agent" "$branch" "$checkout" "$base" ready
    echo "ready $base"
}

add_worktree() {
    local root="$1" branch="$2" checkout="$3" base="$4"
    git_in "$root" worktree add --quiet -b "$branch" "$checkout" "$base" >/dev/null 2>&1 || refuse collision
}

# Whether Git lists the checkout as a worktree on the branch.
is_registered() {
    git_in "$1" worktree list --porcelain | awk -v path="$2" -v ref="refs/heads/$3" '
        $1 == "worktree" { current = substr($0, 10) }
        $1 == "branch" && current == path && $2 == ref { found = 1 }
        END { exit found ? 0 : 1 }'
}

# Whether Git lists the checkout as a worktree at all, as it does for one whose folder is gone.
is_listed() {
    git_in "$1" worktree list --porcelain | awk -v path="$2" '
        $1 == "worktree" && substr($0, 10) == path { found = 1 }
        END { exit found ? 0 : 1 }'
}

is_checked_out_anywhere() {
    git_in "$1" worktree list --porcelain | grep -qx "branch refs/heads/$2"
}

field() {
    sed -n "s/^$2=//p" "$1" | head -n 1
}

# The receipt is replaced in one step, so an interruption leaves the old one or the new one.
write_receipt() {
    local receipt="$1"
    printf 'owner=%s\nbranch=%s\ncheckout=%s\nbase=%s\nstate=%s\n' "$2" "$3" "$4" "$5" "$6" >"$receipt.writing"
    chmod 0600 "$receipt.writing"
    mv -f "$receipt.writing" "$receipt"
}

main "$@"
