#!/bin/sh
# Shared by the install and update scripts: a branch's release as GitHub serves it, one tarball with one top folder.
#   . scripts/lib/release.sh

# Downloads the branch's tarball: download_release <repository> <branch> <file>
download_release() {
    curl -fsSL "$1/archive/refs/heads/$2.tar.gz" -o "$3"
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
