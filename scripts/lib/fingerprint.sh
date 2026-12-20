#!/bin/sh
# Shared by the project's shell scripts: telling whether the files an image is built from changed.
#   . scripts/lib/fingerprint.sh

# Prints a fingerprint of a build context folder: its path and the digest of every file, but the files the
# ignore file and the extra names leave out. A folder that is not there has the fingerprint "missing".
# hash_context <folder> <ignore file> <name>...
hash_context() {
    local folder=$1 ignored=$2 pattern patterns
    shift 2
    [ -d "$folder" ] || { echo missing; return 0; }
    patterns=$( { printf '%s\n' "$@"; ignore_patterns "$ignored"; } )
    set --
    while IFS= read -r pattern; do
        [ -z "$pattern" ] || set -- "$@" -path "./$pattern" -prune -o
    done <<EOF_PATTERNS
$patterns
EOF_PATTERNS
    # One cksum reads every file: one for each takes half a minute on a small server.
    (cd "$folder" && find . "$@" -type f -exec cksum {} + | sort -k 3 | cksum)
}

# Prints the patterns of an ignore file: no comments, no blank lines, no re-includes, no trailing slashes.
ignore_patterns() {
    [ -f "$1" ] || return 0
    sed -e '/^#/d' -e '/^!/d' -e '/^[[:space:]]*$/d' -e 's|/$||' "$1"
}
