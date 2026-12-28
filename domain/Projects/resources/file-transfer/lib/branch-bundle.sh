# Makes or restores a bundle for one branch. The source and destination keep their checked-out branches.

# Git with nothing of this script's environment. It gets a name for what it writes down, as it would look up that of the
# machine, and wait seconds where there is no network.
bundle_git() {
    env -i PATH="$PATH" HOME=/nonexistent GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null GIT_TERMINAL_PROMPT=0 \
        GIT_COMMITTER_NAME=Journal GIT_COMMITTER_EMAIL=journal@localhost GIT_ALLOW_PROTOCOL=file git -c core.hooksPath=/dev/null -c core.fsmonitor=false -c gc.auto=0 \
        -c credential.helper= -c safe.directory='*' "$@"
}

# Checks the accepted file history and the tree that will be checked out.
check_bundle_branch() (
    local repository=$1 ref=$2 private=$3 names history tree result
    names=$(mktemp "${TMPDIR:-/tmp}/journal-bundle-paths.XXXXXX") || return 1
    trap 'rm -f -- "$names"' 0
    bundle_git -C "$repository" log --format= --name-only --no-renames --diff-merges=separate -z "$ref" > "$names" || return 1
    history=$(tr '\000' '\n' < "$names")
    if hold_private_path "$history" "$private" || printf '%s\n' "$history" | grep -Eq '(^|/)\.journal(/|$)'; then
        printf 'refused private\n' >&2
        return 1
    fi

    tree=$(bundle_git -C "$repository" ls-tree -r --full-tree "$ref") || return 1
    if printf '%s\n' "$tree" | grep -q '^160000 '; then
        printf 'refused submodules\n' >&2
        return 1
    fi

    result=0
    bundle_git -C "$repository" grep -Iq -e '^version https://git-lfs.github.com/spec/v1$' "$ref" -- || result=$?
    if [ "$result" != 1 ]; then
        printf 'refused large file pointers\n' >&2
        return 1
    fi
)

# Packs a commit and its ancestors into a bundle with a single ref, returning the full selected commit.
pack_branch_bundle() (
    local source=$1 wanted=$2 branch=$3 output=$4 private=$5 known=${6:-}
    local work common commit format ref="refs/heads/$branch"
    [ ! -e "$output" ] || return 1
    bundle_git check-ref-format "$ref" || return 1
    commit=$(bundle_git -C "$source" rev-parse --verify --end-of-options "${wanted:-HEAD}^{commit}") || return 1
    common=$(bundle_git -C "$source" rev-parse --path-format=absolute --git-common-dir) || return 1
    format=$(bundle_git -C "$source" rev-parse --show-object-format) || return 1
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal-bundle.XXXXXX") || return 1
    trap 'rm -rf -- "$work"' 0
    bundle_git init --bare --quiet --object-format="$format" "$work" || return 1
    printf '%s\n' "$common/objects" > "$work/objects/info/alternates" || return 1
    bundle_git -C "$work" update-ref "$ref" "$commit" || return 1
    check_bundle_branch "$work" "$ref" "$private" || return 1
    set -- "$ref"
    if [ -n "$known" ] && [ "$known" != "$commit" ] && bundle_git -C "$work" merge-base --is-ancestor "$known" "$commit"; then
        set -- "$@" "^$known"
    fi
    bundle_git -C "$work" bundle create --quiet "$output" "$@" || return 1
    printf '%s\n' "$commit"
)

# Packs the branch, index and non-ignored working files without updating the source repository.
pack_branch_snapshot() (
    local source=$1 branch=$2 output=$3 private=$4 known=${5:-}
    local work common format base index_tree index_commit working_tree snapshot
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal-snapshot.XXXXXX") || return 1
    trap 'rm -rf -- "$work"' 0
    common=$(bundle_git -C "$source" rev-parse --path-format=absolute --git-common-dir) || return 1
    format=$(bundle_git -C "$source" rev-parse --show-object-format) || return 1
    base=$(bundle_git -C "$source" rev-parse --verify HEAD) || return 1
    bundle_git init --bare --quiet --object-format="$format" "$work" || return 1
    printf '%s\n' "$common/objects" > "$work/objects/info/alternates" || return 1
    bundle_git -C "$source" ls-files --stage -z > "$work/staged" || return 1
    bundle_git --git-dir="$work" update-index -z --index-info < "$work/staged" || return 1
    index_tree=$(bundle_git -C "$work" write-tree) || return 1
    index_commit=$(make_snapshot_commit "$work" "$index_tree" -p "$base") || return 1
    bundle_git -C "$source" ls-files --modified --deleted --others --exclude-standard -z > "$work/changed" || return 1
    if [ -s "$work/changed" ]; then
        bundle_git --literal-pathspecs --git-dir="$work" --work-tree="$source" add -A \
            --pathspec-from-file="$work/changed" --pathspec-file-nul || return 1
    fi
    working_tree=$(bundle_git -C "$work" write-tree) || return 1
    snapshot=$(make_snapshot_commit "$work" "$working_tree" -p "$base" -p "$index_commit") || return 1
    pack_branch_bundle "$work" "$snapshot" "$branch" "$output" "$private" "$known"
)

make_snapshot_commit() {
    local repository=$1 tree=$2
    shift 2
    bundle_git -C "$repository" -c user.name=Journal -c user.email=journal@localhost \
        commit-tree "$tree" "$@" -m 'Journal snapshot'
}

# Restores the branch and index underneath the snapshot's checked-out files.
restore_branch_snapshot() {
    local copy=$1 snapshot=$2 base staged staged_base
    base=$(bundle_git -C "$copy" rev-parse --verify "$snapshot^1") || return 1
    staged=$(bundle_git -C "$copy" rev-parse --verify "$snapshot^2") || return 1
    staged_base=$(bundle_git -C "$copy" rev-parse --verify "$staged^1") || return 1
    [ "$base" = "$staged_base" ] || return 1
    bundle_git -C "$copy" reset --quiet --mixed "$base" && bundle_git -C "$copy" read-tree "$staged"
}

# Fetches the one advertised branch into a fresh repository and checks it before any caller publishes it.
check_incoming_bundle() {
    local bundle=$1 branch=$2 repository=$3 private=$4 store=${5:-} heads commit format ref
    ref="refs/heads/$branch"
    bundle_git check-ref-format "$ref" || return 1
    heads=$(bundle_git bundle list-heads "$bundle") || return 1
    commit=${heads%% *}
    [ "$heads" = "$commit $ref" ] || return 1
    format=$(bundle_object_format "$commit") || return 1
    bundle_git init --bare --quiet --object-format="$format" "$repository" || return 1
    if [ -n "$store" ] && [ -d "$store/objects" ]; then
        printf '%s\n' "$store/objects" > "$repository/objects/info/alternates" || return 1
    fi
    bundle_git -C "$repository" bundle verify --quiet "$bundle" || return 1
    bundle_git -C "$repository" fetch --quiet --no-tags --no-write-fetch-head "$bundle" "$ref:$ref" || return 1
    check_bundle_branch "$repository" "$ref" "$private" || return 1
    printf '%s\n' "$commit"
}

# Checks the uploaded file and reports its commit without keeping anything in the target repository.
inspect_branch_bundle() (
    local work
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal-bundle.XXXXXX") || return 1
    trap 'rm -rf -- "$work"' 0
    check_incoming_bundle "$1" "$2" "$work" "$3" "${4:-}"
)

# Keeps commits from a verified bundle in the project's shared Git store.
store_branch_bundle() {
    local bundle=$1 branch=$2 store=$3 commit=$4 format ref
    ref="refs/heads/$branch"
    format=$(bundle_object_format "$commit") || return 1
    bundle_git init --bare --quiet --object-format="$format" "$store" || return 1
    bundle_git -C "$store" fetch --quiet --no-tags --no-write-fetch-head "$bundle" "$ref:$ref"
}

# Publishes only the returned branch, with Git refusing rewinds and any update to a checked-out branch.
accept_branch_bundle() (
    local bundle=$1 branch=$2 destination=$3 private=$4 work commit ref
    ref="refs/heads/$branch"
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal-bundle.XXXXXX") || return 1
    trap 'rm -rf -- "$work"' 0
    commit=$(check_incoming_bundle "$bundle" "$branch" "$work" "$private") || return 1
    bundle_git -C "$destination" fetch --quiet --no-tags --no-recurse-submodules --no-write-fetch-head "$work" "$ref:$ref" || return 1
    printf '%s\n' "$commit"
)

# Makes a separate new working folder from a checked bundle. Its caller only installs it after this succeeds.
unpack_branch_bundle() (
    local bundle=$1 branch=$2 copy=$3 private=$4 work commit format ref
    ref="refs/heads/$branch"
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal-bundle.XXXXXX") || return 1
    trap 'rm -rf -- "$work"' 0
    commit=$(check_incoming_bundle "$bundle" "$branch" "$work" "$private") || return 1
    format=$(bundle_object_format "$commit") || return 1
    bundle_git init --quiet --object-format="$format" "$copy" || return 1
    bundle_git -C "$copy" fetch --quiet --no-tags --no-write-fetch-head "$work" "$ref:$ref" || return 1
    bundle_git -C "$copy" switch --quiet "$branch" || return 1
    printf '%s\n' "$commit"
)

# The Git object format named by the bundle's advertised object id.
bundle_object_format() {
    case "$1" in '' | *[!0-9a-f]*) return 1 ;; esac
    case "${#1}" in
        40) printf '%s\n' sha1 ;;
        64) printf '%s\n' sha256 ;;
        *) return 1 ;;
    esac
}
