#!/bin/sh
# Builds a transfer's history under the folder given: target, a repository with one commit, and machine, its clone with
# one more commit, bundled whole into history.bundle; with private, the machine's history once held CLAUDE.local.md.
set -eu

main() {
    local root=$1 kind=${2:-plain}
    make_target "$root/target"
    git clone -q "$root/target" "$root/machine"
    add_commits "$root/machine" "$kind"
    git -C "$root/machine" bundle create -q "$root/history.bundle" --all
}

make_target() {
    mkdir -p "$1"
    cd "$1"
    git init -q
    git config user.email test@example.com
    git config user.name Test
    printf 'a\n' > README
    git add README
    git commit -qm first
}

add_commits() {
    cd "$1"
    git config user.email test@example.com
    git config user.name Test
    if [ "$2" = private ]; then
        printf 'mine\n' > CLAUDE.local.md
        git add CLAUDE.local.md
        git commit -qm private
        git rm -q CLAUDE.local.md
        git commit -qm forgotten
    fi
    printf 'b\n' >> README
    git commit -qam second
}

main "$@"
