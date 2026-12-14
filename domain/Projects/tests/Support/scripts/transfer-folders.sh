#!/bin/sh
# Builds the two folders of a transfer under the folder given: server, a repository with one commit, and machine, its
# clone. The machine changes README, makes run.sh executable, adds an ignored file and a pipe, and both change shared.txt.
set -eu

main() {
    local root=$1
    make_server "$root/server"
    git clone -q "$root/server" "$root/machine"
    change_machine "$root/machine"
    printf 'server\n' > "$root/server/shared.txt"
}

make_server() {
    mkdir -p "$1"
    cd "$1"
    git init -q
    git config user.email test@example.com
    git config user.name Test
    printf 'a\n' > README
    printf 'x\n' > run.sh
    printf 's\n' > shared.txt
    printf 'ignored\n' > .gitignore
    git add README run.sh shared.txt .gitignore
    git commit -qm first
}

change_machine() {
    cd "$1"
    printf 'a\nb\n' > README
    chmod +x run.sh
    printf 'machine\n' > shared.txt
    printf 'i\n' > ignored
    mkfifo pipe
}

main "$@"
