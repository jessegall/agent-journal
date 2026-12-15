#!/bin/sh
# Copies SOURCE into TARGET with every file, link and mode (MODE copy), or compares both (MODE compare); exits 1 when the
# two differ, printing the first difference.
set -eu

main() {
    case "${MODE:-compare}" in
        copy) copy_folder ;;
        *) compare_folders ;;
    esac
}

# Everything comes along: hidden and ignored files, the .git folder, links as links and executable bits. The agents' own
# user owns the copy, as it works in it.
copy_folder() {
    cp -a "$SOURCE/." "$TARGET/"
    chown -R "$AGENT_OWNER" "$TARGET"
}

# Both hold the same names, link targets, modes, sizes and SHA-256 digests.
compare_folders() {
    list_files "$SOURCE" > /tmp/source.list
    list_files "$TARGET" > /tmp/target.list
    cmp -s /tmp/source.list /tmp/target.list && return 0
    diff /tmp/source.list /tmp/target.list | head -n 5
    exit 1
}

# One line per file: its path with its mode, size and digest, or a link with its target, sorted.
list_files() {
    (
        cd "$1"
        find . -type f -exec sh -c 'printf "%s %s %s %s\n" "$1" "$(stat -c %a "$1")" "$(stat -c %s "$1")" "$(sha256sum < "$1" | cut -d " " -f 1)"' _ {} \;
        find . -type l -exec sh -c 'printf "%s -> %s\n" "$1" "$(readlink "$1")"' _ {} \;
    ) | sort
}

main "$@"
