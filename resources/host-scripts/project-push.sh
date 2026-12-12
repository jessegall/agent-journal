#!/bin/sh
# Pushes a public repository to a journal volume by cloning it there once per attempt, fenced under the volume's lock, and publishes
# it as project/ in one rename; prints ok, stale (with the attempt), network, not-found-or-private, storage-full, empty
# or refused-url and exits 0, or broken-volume and exits 1. Usage: project-push.sh <volume root> <repository> <attempt>
set -u

main() {
    local root="$1" repository="$2" attempt="$3"
    case "$attempt" in '' | *[!0-9]*) echo refused-url; exit 0 ;; esac
    case "$repository" in -*) echo refused-url; exit 0 ;; esac
    [ -d "$root" ] && [ ! -L "$root" ] || { echo broken-volume; exit 1; }

    mkdir -p "$root/.import" "$root/staging"
    lock="$root/.import/lock"
    acquire_lock "$lock" || { echo network; exit 0; }
    trap 'rmdir -- "$lock" 2>/dev/null || :' EXIT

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
    env -u SSH_AUTH_SOCK HOME=/tmp GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null GIT_TERMINAL_PROMPT=0 \
        env GIT_ASKPASS=/bin/false GIT_ALLOW_PROTOCOL="${GIT_ALLOW_PROTOCOL:-https}" \
        git -c core.hooksPath=/dev/null -c credential.helper= -c http.followRedirects=false \
        -c submodule.recurse=false -c core.fsmonitor=false "$@"
}

# Clones the repository's default branch; a failure prints its category, and git's own output on standard error.
clone() {
    local repository="$1" staging="$2" said
    said="$(git_safely clone --quiet --no-recurse-submodules -- "$repository" "$staging" 2>&1)" && return 0
    rm -rf "$staging"
    printf '%s\n' "$said" >&2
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

# The volume's lock, waited for a minute at most.
acquire_lock() {
    local tries=0
    until mkdir "$1" 2>/dev/null; do
        tries=$((tries + 1))
        [ "$tries" -ge 60 ] && return 1
        sleep 1
    done
}

main "$@"
