#!/bin/sh
# Moves the files of a transfer. MODE apply writes into TARGET each path in PATHS (one a line) that the archive ARCHIVE
# holds, and deletes each one it does not hold; an archive with any other entry changes nothing. MODE pack writes the
# paths of PATHS that SOURCE holds into ARCHIVE. MODE clone makes TARGET a clone of REMOTE at COMMIT, or an empty repository.
set -eu

main() {
    case "${MODE:-apply}" in
        pack) pack_files ;;
        clone) clone_remote ;;
        *) apply_files ;;
    esac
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
    listed=$(mktemp)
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

# The chosen paths that exist, packed with their modes and links as they are; none leaves no archive.
pack_files() {
    local existing path
    existing=$(mktemp)
    cd "$SOURCE"
    while IFS= read -r path; do
        if [ -e "$path" ] || [ -L "$path" ]; then
            printf '%s\n' "$path"
        fi
    done < "$PATHS" > "$existing"
    rm -f "$ARCHIVE"
    [ -s "$existing" ] && tar -cf "$ARCHIVE" -T "$existing"
    rm -f "$existing"
}

# A public repository over HTTPS only, with no prompt and no stored login; the commit when the remote has it.
clone_remote() {
    cd "$TARGET"
    if [ -z "${REMOTE:-}" ]; then
        git init -q .
        return 0
    fi
    git_safely clone -q --no-recurse-submodules -- "$REMOTE" . || exit 1
    if [ -n "${COMMIT:-}" ]; then
        git_safely checkout -q "$COMMIT" 2> /dev/null || :
    fi
}

git_safely() {
    env HOME=/tmp GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null GIT_TERMINAL_PROMPT=0 GIT_ASKPASS=/bin/false GIT_ALLOW_PROTOCOL=https \
        git -c core.hooksPath=/dev/null -c credential.helper= -c safe.directory='*' "$@"
}

main "$@"
