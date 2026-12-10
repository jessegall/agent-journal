#!/bin/sh
# Shared by the project's shell scripts: telling whether the files an image is built from changed.
#   . scripts/lib/fingerprint.sh

# Prints a fingerprint of a build context folder: its path and the checksum of every file, but the files the
# ignore file and the extra names leave out. A folder that is not there has the fingerprint "missing".
# fingerprint_context <folder> <ignore file> <name>...
fingerprint_context() {
    local folder=$1 ignored=$2 file patterns
    shift 2
    [ -d "$folder" ] || { echo missing; return 0; }
    patterns=$( { printf '%s\n' "$@"; ignore_patterns "$ignored"; } )
    (
        cd "$folder" &&
        find . -type f | sort | while IFS= read -r file; do
            is_ignored "${file#./}" "$patterns" && continue
            printf '%s %s\n' "$file" "$(cksum < "$file")"
        done | cksum
    )
}

# Prints the patterns of an ignore file: no comments, no blank lines, no re-includes, no trailing slashes.
ignore_patterns() {
    [ -f "$1" ] || return 0
    sed -e '/^#/d' -e '/^!/d' -e '/^[[:space:]]*$/d' -e 's|/$||' "$1"
}

# Whether the path, or a folder above it, is named by one of the patterns (one a line).
is_ignored() {
    local pattern
    while IFS= read -r pattern; do
        [ -n "$pattern" ] || continue
        # shellcheck disable=SC2254
        case $1 in $pattern | $pattern/*) return 0 ;; esac
    done <<EOF_PATTERNS
$2
EOF_PATTERNS
    return 1
}
