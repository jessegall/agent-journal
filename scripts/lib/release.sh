#!/bin/sh
# Shared by the install and update scripts: a branch's release as GitHub serves it, one tarball with one top folder.
#   . scripts/lib/github-key.sh; . scripts/lib/release.sh

# Downloads the branch's tarball, with the journal's GitHub key when GitHub refuses it without one; ends with 22, as curl
# does, when it stays refused: download_release <repository> <branch> <file>
download_release() {
    local key code=0
    curl -fsSL "$1/archive/refs/heads/$2.tar.gz" -o "$3" || code=$?
    [ "$code" -eq 22 ] || return "$code"
    key=$(read_repository_key "$1") || return 22
    print_curl_login "$key" | curl -fsSL -K - "$(print_private_address "$1" "$2")" -o "$3"
}

# Where GitHub serves a branch's tarball to who signs in with a key: its API.
print_private_address() {
    printf 'https://api.github.com/repos/%s/tarball/%s\n' "${1#https://github.com/}" "$2"
}

# Unpacks a release tarball into a new folder, without its top folder: unpack_release <file> <folder>
unpack_release() {
    mkdir -m 700 "$2"
    tar -xzpf "$1" --strip-components=1 -C "$2"
}

# Prints the commit a release tarball was made from: git archive writes it as a comment in the tarball's first header.
commit_of_release() {
    gzip -dc "$1" 2>/dev/null | head -c 1024 | grep -a -o 'comment=[0-9a-f]\{40\}' | head -n 1 | sed 's/^comment=//'
}
