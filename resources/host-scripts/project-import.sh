#!/bin/sh
# Clones a public repository into a project volume the journal hosts, once per attempt, and publishes it as project/.
# Under a lock of the volume, the attempt is fenced: an attempt older than the fence writes nothing. The clone goes to
# staging/<attempt>/, is checked, gets its private .journal and a receipt, and is renamed to project/ in one step; a
# published project is never cloned, cleaned or replaced again, and its receipt completes a lost publication.
# Prints one category and the attempt, then exits 0, except a broken volume, which exits 1:
#   ok <attempt>, stale <attempt>, network, not-found-or-private, storage-full, empty, refused-url.
# Usage: project-import.sh <volume root> <repository> <attempt>
set -u

main() {
    local root="$1" repository="$2" attempt="$3"
    case "$attempt" in '' | *[!0-9]*) echo refused-url; exit 0 ;; esac
    case "$repository" in -*) echo refused-url; exit 0 ;; esac
    [ -d "$root" ] && [ ! -L "$root" ] || { echo broken-volume; exit 1; }

    mkdir -p "$root/.import" "$root/staging"
    lock "$root"
    trap 'unlock' EXIT

    local fence published
    fence="$(cat "$root/.import/fence" 2>/dev/null || echo 0)"
    if [ "$attempt" -lt "$fence" ]; then
        echo "stale $attempt"
        exit 0
    fi
    echo "$attempt" >"$root/.import/fence.writing" && mv -f "$root/.import/fence.writing" "$root/.import/fence"

    if [ -f "$root/project/.journal/import-receipt" ]; then
        published="$(sed -n 's/^attempt=//p' "$root/project/.journal/import-receipt")"
        echo "ok $published"
        exit 0
    fi

    local staging="$root/staging/$attempt"
    if [ ! -f "$staging/.journal/import-receipt" ]; then
        rm -rf "$staging"
        clone "$repository" "$staging" || exit 0
        prepare "$staging" "$attempt" || exit 0
    fi
    [ -e "$root/project" ] && { echo "stale $attempt"; exit 0; }
    mv "$staging" "$root/project" || { echo storage-full; exit 0; }
    echo "ok $attempt"
}

git_safely() {
    HOME=/tmp GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null GIT_TERMINAL_PROMPT=0 GIT_ASKPASS=/bin/false \
        SSH_AUTH_SOCK= GIT_ALLOW_PROTOCOL="${GIT_ALLOW_PROTOCOL:-https}" \
        git -c core.hooksPath=/dev/null -c credential.helper= -c http.followRedirects=false \
        -c submodule.recurse=false -c core.fsmonitor=false "$@"
}

# Clones the repository's default branch; a failure prints its category.
clone() {
    local repository="$1" staging="$2" said
    said="$(git_safely clone --quiet --no-recurse-submodules -- "$repository" "$staging" 2>&1)" && return 0
    rm -rf "$staging"
    case "$said" in
        *"No space left"* | *"disk quota"*) echo storage-full ;;
        *"not found"* | *"Authentication"* | *"could not read Username"* | *"403"* | *"404"*) echo not-found-or-private ;;
        *"transport"*"not allowed"* | *"unsupported"*) echo refused-url ;;
        *) echo network ;;
    esac
    return 1
}

# Checks the clone holds a commit, makes its private .journal folder out of Git's sight, and writes the receipt.
prepare() {
    local staging="$1" attempt="$2" head
    head="$(git_safely -C "$staging" rev-parse --verify --quiet 'HEAD^{commit}')" || { rm -rf "$staging"; echo empty; return 1; }
    git_safely -C "$staging" remote remove origin >/dev/null 2>&1
    mkdir -m 0700 "$staging/.journal" || { rm -rf "$staging"; echo storage-full; return 1; }
    echo '/.journal/' >>"$staging/.git/info/exclude"
    printf 'attempt=%s\nhead=%s\n' "$attempt" "$head" >"$staging/.journal/import-receipt" ||
        { rm -rf "$staging"; echo storage-full; return 1; }
}

lock() {
    local tries=0
    LOCK="$1/.import/lock"
    until mkdir "$LOCK" 2>/dev/null; do
        tries=$((tries + 1))
        [ "$tries" -ge 60 ] && { LOCK=""; echo network; exit 0; }
        sleep 1
    done
}

unlock() {
    [ -n "${LOCK:-}" ] && rmdir "$LOCK" 2>/dev/null
    return 0
}

main "$@"
