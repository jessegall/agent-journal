#!/bin/sh
# Moves the files of a transfer, by MODE: apply writes the chosen PATHS from ARCHIVE into TARGET, pack packs them from
# SOURCE into ARCHIVE, clone makes TARGET a clone of REMOTE on BRANCH at COMMIT, branches prints the branches of REMOTE,
# and history fetches the git bundle BUNDLE into TARGET. Each step says above it what it refuses.
set -eu

. "$(dirname "$0")/private-paths.sh"
. "$(dirname "$0")/lib/branch-bundle.sh"
. "$(dirname "$0")/lib/private-bundle.sh"

# Where a push goes from a clone agents may not push from: nowhere, and the refusal of Git names it.
NO_PUSH_ADDRESS=ask-your-user-before-a-push

main() {
    case "${MODE:-apply}" in
        pack) pack_files ;;
        clone) clone_remote ;;
        branches) list_branches ;;
        history) fetch_history ;;
        pack-branch) pack_project_branch ;;
        pack-private) pack_private_files "$SOURCE" "$PRIVATE_PATHS" "$BUNDLE" ;;
        check-branch) check_project_branch ;;
        accept-branch) accept_branch_bundle "$BUNDLE" "$BRANCH" "$TARGET" "${PRIVATE_FILES:-}" ;;
        *) apply_files ;;
    esac
}

pack_project_branch() {
    local commit
    commit=$(pack_branch_bundle "$SOURCE" "${COMMIT:-}" "$BRANCH" "$BUNDLE" "${PRIVATE_FILES:-}") || return 1
    store_branch_bundle "$BUNDLE" "$BRANCH" "$STORE" "$commit" || return 1
    printf '%s\n' "$commit"
}

check_project_branch() {
    local commit
    commit=$(inspect_branch_bundle "$BUNDLE" "$BRANCH" "${PRIVATE_FILES:-}" "$STORE") || return 1
    store_branch_bundle "$BUNDLE" "$BRANCH" "$STORE" "$commit" || return 1
    pack_branch_bundle "$STORE" "$commit" "$BRANCH" "$OUTPUT" "${PRIVATE_FILES:-}"
}

apply_files() {
    cd "$TARGET"
    refuse_unchosen_entries
    delete_missing
    extract_archive
}

# Every entry of the archive must be one of the chosen paths, so nothing else in the folder can change.
refuse_unchosen_entries() {
    local entry
    [ -f "$ARCHIVE" ] || return 0
    tar -tf "$ARCHIVE" | while IFS= read -r entry; do
        grep -qxF -- "$entry" "$PATHS" || { echo "refused $entry"; exit 1; }
    done
}

# A chosen path the archive does not hold was deleted where the files came from.
delete_missing() {
    local listed path
    listed=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX")
    [ -f "$ARCHIVE" ] && tar -tf "$ARCHIVE" > "$listed"
    while IFS= read -r path; do
        grep -qxF -- "$path" "$listed" || rm -f -- "$path"
    done < "$PATHS"
    rm -f "$listed"
}

extract_archive() {
    [ -f "$ARCHIVE" ] || return 0
    tar -xf "$ARCHIVE" --no-same-owner
}

# The chosen paths that exist, packed with their modes and links as they are into the empty archive the journal made,
# the one file there this user may write; none leaves it empty.
pack_files() {
    local existing
    existing=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX")
    cd "$SOURCE"
    keep_existing_paths < "$PATHS" > "$existing"
    if [ -s "$existing" ]; then
        tar -cf "$ARCHIVE" -T "$existing"
    fi
    rm -f "$existing"
}

# A repository over HTTPS, with no prompt and no stored login, on BRANCH when given, else on its default branch; the
# commit when the remote has it. WITHOUT_PUSH=yes makes a plain push from the clone go nowhere.
clone_remote() {
    cd "$TARGET"
    if [ -z "${REMOTE:-}" ]; then
        git init -q .
        return 0
    fi
    set -- -q --no-recurse-submodules
    if [ -n "${BRANCH:-}" ]; then
        set -- "$@" --branch "$BRANCH"
    fi
    run_git_over "$(remote_protocols)" clone "$@" -- "$REMOTE" . || exit 1
    if [ "${WITHOUT_PUSH:-}" = yes ]; then
        run_git_over https remote set-url --push origin "$NO_PUSH_ADDRESS"
    fi
    if [ -n "${COMMIT:-}" ]; then
        run_git_over https checkout -q "$COMMIT" 2> /dev/null || :
    fi
}

# The branch names of a repository over HTTPS, one a line, its default branch first.
list_branches() {
    local symbolic heads default
    symbolic=$(run_git_over "$(remote_protocols)" ls-remote --symref -- "$REMOTE" HEAD) || exit 1
    heads=$(run_git_over "$(remote_protocols)" ls-remote --heads -- "$REMOTE") || exit 1
    default=$(printf '%s\n' "$symbolic" | sed -n 's|^ref: refs/heads/\(.*\)[[:space:]]HEAD$|\1|p')
    if [ -n "$default" ]; then
        printf '%s\n' "$default"
    fi
    printf '%s\n' "$heads" | sed -n 's|^[^[:space:]]*[[:space:]]refs/heads/||p' | grep -vxF -e "$default" || :
}

# How Git may reach REMOTE: over HTTPS. The settings in GIT_CONFIG_* lead it to the journal over its own network, which
# signs in itself; without those no address goes over plain HTTP.
remote_protocols() {
    case "${GIT_CONFIG_COUNT:-0} $REMOTE" in
        '0 '*) echo https ;;
        *' https://'*) echo https:http ;;
        *) echo https ;;
    esac
}

# The machine's commits beside the journal's own branches, and the current branch moved to them when nothing is lost.
fetch_history() {
    local head
    cd "$TARGET"
    run_git_over file bundle verify -q "$BUNDLE" > /dev/null 2>&1 || { echo "refused bundle"; exit 1; }
    run_git_over file fetch -q "$BUNDLE" '+refs/heads/*:refs/incoming/*' || exit 1
    refuse_private_history
    publish_incoming
    head=$(run_git_over file bundle list-heads "$BUNDLE" | sed -n 's/^\([^ ]*\) HEAD$/\1/p')
    [ -n "$head" ] && run_git_over file merge -q --ff-only "$head" 2> /dev/null || :
}

# A driver's private file, one name to a line in PRIVATE_FILES, or the .journal folder anywhere in the incoming
# history, also deleted later, refuses all of it, and so does a history Git cannot read; the machine's earlier branches
# stay as they were.
refuse_private_history() {
    local names
    if ! names=$(run_git_over file log --glob=refs/incoming --format= --name-only); then
        drop_incoming
        echo "unread history"
        exit 1
    fi
    if hold_private_path "$names" "${PRIVATE_FILES:-}"; then
        drop_incoming
        echo "refused private"
        exit 1
    fi
}

# The incoming branches thrown away.
drop_incoming() {
    local reference
    run_git_over file for-each-ref --format='%(refname)' refs/incoming | while IFS= read -r reference; do
        run_git_over file update-ref -d "$reference"
    done
}

# The checked incoming branches moved beside the journal's own as the machine's.
publish_incoming() {
    local reference object
    run_git_over file for-each-ref --format='%(refname) %(objectname)' refs/incoming | while read -r reference object; do
        run_git_over file update-ref "refs/remotes/machine/${reference#refs/incoming/}" "$object"
        run_git_over file update-ref -d "$reference"
    done
}

# Git with no prompt, stored login or hook, reaching only over the protocol named first: https for a remote, file for a bundle.
run_git_over() {
    local protocol=$1
    shift
    env HOME=/tmp GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null GIT_TERMINAL_PROMPT=0 GIT_ASKPASS=/bin/false GIT_ALLOW_PROTOCOL="$protocol" \
        git -c core.hooksPath=/dev/null -c credential.helper= -c safe.directory='*' "$@"
}

main "$@"
