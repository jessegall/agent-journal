#!/bin/sh
# Fills an empty workspace with a self-contained clone, using a deploy key from input when supplied.
# Usage: workspace-clone.sh <repository> <revision> <branch> <folder>
set -eu

main() {
    local repository="$1" revision="$2" branch="$3" folder="$4"
    [ -d "$folder/.git" ] && exit 0
    credentials=$(mktemp -d) || exit 1
    trap 'rm -rf -- "$credentials"' EXIT
    (umask 077; cat > "$credentials/deploy_key")
    if [ -s "$credentials/deploy_key" ]; then
        JOURNAL_GIT_CREDENTIALS=$credentials
        GIT_SSH_COMMAND='ssh -i "$JOURNAL_GIT_CREDENTIALS/deploy_key" -o IdentitiesOnly=yes -o BatchMode=yes -o StrictHostKeyChecking=accept-new -o UserKnownHostsFile="$JOURNAL_GIT_CREDENTIALS/known_hosts"'
        export JOURNAL_GIT_CREDENTIALS GIT_SSH_COMMAND
    fi

    clone "$repository" "$revision" "$branch" "$folder" || { empty_folder "$folder"; exit 1; }
}

clone() {
    local repository="$1" revision="$2" branch="$3" folder="$4"
    git clone --quiet --no-local --no-hardlinks --no-checkout --config core.hooksPath=/dev/null -- "$repository" "$folder" ||
        return 1
    git -C "$folder" checkout --quiet -B "$branch" "$revision" -- || return 1
    git -C "$folder" remote remove origin || return 1
    rm -rf "$folder/.git/hooks"
}

# A failed clone leaves the volume as empty as it came, so the next start clones again.
empty_folder() {
    find "$1" -mindepth 1 -delete
}

main "$@"
