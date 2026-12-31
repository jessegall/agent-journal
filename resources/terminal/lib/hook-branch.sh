#!/bin/sh
# The Git branch the agent works on, and how far its copy lies behind the branch it was made from. Sourced by
# journal-hook.sh; needs hook-transcript.sh.

# The most files that changed on both sides a hook names.
LAG_FILES=20

# Finds the Git branch of the folder the agent works in, or the short commit of a copy on none. The branch stands in a
# file of the repository, so only a copy on none needs Git, once for each commit, which the folder of another user may
# not stop, as in a container.
find_branch() {
    local folder=$HOOK_FOLDER git head=
    [ -z "$HOOK_AGENT" ] && [ -n "$folder" ] || return 0
    while [ ! -e "$folder/.git" ]; do
        case "$folder" in /?*) folder=${folder%/*} ;; *) return 0 ;; esac
    done
    git=$folder/.git
    if [ -f "$git" ]; then
        read -r git < "$git" || return 0
        git=${git#gitdir: }
        case "$git" in /*) ;; *) git=$folder/$git ;; esac
    fi
    [ ! -f "$git/HEAD" ] || read -r head < "$git/HEAD" || :
    case "$head" in
        '') ;;
        'ref: refs/heads/'*) BRANCH=${head#ref: refs/heads/} ;;
        "$LOOK_COMMIT") BRANCH=$LOOK_SHORT ;;
        *)
            ! command -v git > /dev/null 2>&1 || BRANCH=$(git_in "$HOOK_FOLDER" rev-parse --short HEAD) || :
            [ -z "$BRANCH" ] || { LOOK_COMMIT=$head LOOK_SHORT=$BRANCH BRANCH_CHANGED=yes; }
            ;;
    esac
}

# Adds the branch, which every tool brings along. One of ordinary signs alone needs no program: it stands in JSON as it
# is, behind what jq wrote.
add_branch() {
    [ -n "$BRANCH" ] && [ "$HOOK_READ" = yes ] || return 0
    case "$BRANCH" in
        *[!A-Za-z0-9._/@+=,-]*) ;;
        *)
            case "$PAYLOAD" in
                '{}') PAYLOAD='{"journal_branch":"'$BRANCH'"}' && return 0 ;;
                '{'*'}') PAYLOAD=${PAYLOAD%?}',"journal_branch":"'$BRANCH'"}' && return 0 ;;
            esac
            ;;
    esac
    add_fact '{journal_branch: $branch}' --arg branch "$BRANCH" || :
}

# How far the agent's own copy lies behind the branch it was made from, at the start of a turn: the commits it misses,
# and the files both sides changed since. Only a copy the journal made names that branch. Commits that the copy and the
# branch both have under another id, after a rebase of the branch, are neither the copy's own changes nor the branch's.
add_lag() {
    local folder=$HOOK_FOLDER base commits both=''
    [ "$HOOK_MOMENT" = UserPromptSubmit ] && [ -z "$HOOK_AGENT" ] || return 0
    [ -n "$folder" ] && command -v git > /dev/null 2>&1 || return 0
    # A copy on no branch has no base, and its commit was found as the branch.
    [ -n "$BRANCH" ] && [ "$BRANCH" != "$LOOK_SHORT" ] || return 0
    base=$(git_in "$folder" config --get "branch.$BRANCH.journalBase") || return 0
    commits=$(git_in "$folder" rev-list --count "HEAD..$base") || return 0
    if [ "$commits" -gt 0 ]; then
        HOOK_SCRATCH=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || return 0
        { git_in "$folder" log --right-only --cherry-pick --name-only --format= "$base...HEAD" &&
            print_loose_files "$folder" "$HOOK_SCRATCH/git"; } | sort -u > "$HOOK_SCRATCH/changed" || return 0
        both=$(git_in "$folder" log --left-only --cherry-pick --name-only --format= "$base...HEAD" | sort -u |
            comm -12 "$HOOK_SCRATCH/changed" - | head -n "$LAG_FILES")
    fi
    add_fact '{journal_lag: {
        base: $base, commit: $commit, commits: $commits, files: ($files | split("\n") | map(select(. != "")))
    }}' --arg base "$base" --arg commit "$(git_in "$folder" rev-parse --short "$base")" --argjson commits "$commits" \
        --arg files "$both" || :
}

# The files on disk that differ from the last commit. Another agent may have written the Git settings of the folder, and
# a filter or a watcher in them is a program that would start here, beside the token of this agent. So Git compares with
# settings of its own, in a folder of its own: print_loose_files <folder> <folder of its own>
print_loose_files() {
    local entry common head
    entry=$(git_in "$1" rev-parse --absolute-git-dir) && [ -f "$entry/index" ] || return 0
    common=$(git_in "$1" rev-parse --path-format=absolute --git-common-dir) || return 0
    head=$(git_in "$1" rev-parse --verify HEAD) || return 0
    if mkdir -p "$2/objects/info" "$2/refs" && cp "$entry/index" "$2/index"; then
        printf 'ref: refs/heads/none\n' > "$2/HEAD"
        printf '%s\n' "$common/objects" > "$2/objects/info/alternates"
        print_file_settings "$1" > "$2/config"
        git -c core.quotePath=false --git-dir="$2" --work-tree="$1" diff --name-only --ignore-submodules=all "$head" \
            2> /dev/null || :
    fi
    rm -rf "$2"
}

# The settings of a folder that say how its files stand on disk, and nothing that names a program.
print_file_settings() {
    printf '[core]\n\trepositoryFormatVersion = 1\n[extensions]\n\tobjectFormat = %s\n[core]\n' \
        "$(git_in "$1" rev-parse --show-object-format)"
    git_in "$1" config --get-regexp '^core\.(filemode|symlinks|ignorecase|precomposeunicode|autocrlf|eol)$' |
        sed -nE 's/^core\.([a-z]+) (true|false|input|lf|crlf|native)$/\1 = \2/p'
}

# Runs Git in a folder that may belong to another user, such as in a container, without what it says on an error. Never
# for what looks at the files on disk: that is print_loose_files.
git_in() {
    local folder=$1
    shift
    git -c safe.directory='*' -c core.quotePath=false -c core.fsmonitor=false -C "$folder" "$@" 2> /dev/null
}
