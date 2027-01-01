#!/bin/sh
# Names what a program of rust/ is built from in one digest: its crate, the crates of ours it uses, the files of the
# journal they take in, the manifest of the workspace and Cargo.lock. The build compiles it in, and an update compares it
# with the digest of the release it installs. With `files` it prints what the digest is made from.
#   sh rust/sources.sh <folder of the program's crate> [files]
set -eu

main() {
    local files sums digest tool='shasum -a 256'
    cd "$(dirname "$0")/.."
    ! command -v sha256sum > /dev/null 2>&1 || tool=sha256sum
    # The crates and the files are words of their own, and none of them has a space in its name.
    # shellcheck disable=SC2046
    files=$(list_files $(list_crates "$1"))
    if [ "${2:-}" = files ]; then
        printf '%s\n' "$files"
        return
    fi
    # shellcheck disable=SC2086
    sums=$($tool $files)
    digest=$(printf '%s\n' "$sums" | $tool)
    printf '%s\n' "${digest%% *}"
}

# The crate and every crate of ours it is built with, one a line: list_crates <folder of the crate>
list_crates() {
    local crate found=
    while [ $# -gt 0 ]; do
        crate=$1
        shift
        case " $found " in *" $crate "*) continue ;; esac
        found="$found $crate"
        # The folders are words of their own.
        # shellcheck disable=SC2046
        set -- "$@" $(list_dependencies "$crate")
    done
    # shellcheck disable=SC2086
    printf '%s\n' $found
}

# The crates of ours a crate takes by their path, without those only its tests take: list_dependencies <folder>
list_dependencies() {
    local line is_for_tests=
    while IFS= read -r line; do
        case $line in
            '[dev-dependencies'*) is_for_tests=yes ;;
            '['*) is_for_tests= ;;
            *'path = "../'*)
                [ -z "$is_for_tests" ] || continue
                line=${line#*'path = "../'}
                printf '%s\n' "${line%%\"*}"
                ;;
        esac
    done < "rust/$1/Cargo.toml"
}

# The files the crates are built from, each once and in one order: list_files <folder>...
list_files() {
    local crate folders= sources
    for crate; do
        folders="$folders rust/$crate"
    done
    # shellcheck disable=SC2086
    sources=$(find $folders -type f ! -path 'rust/*/tests/*' ! -path 'rust/*/examples/*' ! -path 'rust/*/target/*' \
        ! -name .DS_Store)
    {
        printf '%s\n' rust/Cargo.toml rust/Cargo.lock rust/sources.rs rust/sources.sh rust/sources_build.rs "$sources"
        # A file of the journal a program takes into itself is part of it: one three folders up or more.
        # shellcheck disable=SC2086
        sed -n 's/.*include_[a-z]*!("\.\.\/\.\.\/\.\.\/\(\.\.\/\)*\(resources\/[^"]*\)").*/\2/p' $sources
    } | LC_ALL=C sort -u
}

main "$@"
