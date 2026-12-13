#!/bin/sh
# Checks the folder mounted at FOLDER (/folder) without changing anything in it, and prints one line per finding:
#   identity <device:inode>, then fault <code> <detail> for each fault that stops it from being used.
set -eu

main() {
    local folder=${FOLDER:-/folder}
    [ -d "$folder" ] || { echo "fault missing $folder"; exit 0; }
    echo "identity $(stat -c '%d:%i' "$folder")"
    find_link "$folder"
    find_mounts "$folder"
    find_outside_git "$folder"
    find_name_clashes "$folder"
    find_write_access "$folder"
}

# The folder itself was reached through a link, which may point anywhere.
find_link() {
    [ "$(cd "$1" && pwd -P)" = "$1" ] || echo "fault link $(cd "$1" && pwd -P)"
}

# Another disk mounted inside the folder, whose files the journal would reach too.
find_mounts() {
    awk -v root="$1/" '$5 ~ "^"root {print "fault mount " $5}' /proc/self/mountinfo
}

# A Git folder that lies elsewhere, named by a .git file.
find_outside_git() {
    [ -f "$1/.git" ] || return 0
    echo "fault outside_git $(sed -n 's/^gitdir: //p' "$1/.git" | head -n 1)"
}

# Two names that differ only in their capitals, which some disks keep as one file.
find_name_clashes() {
    find -H "$1" -mindepth 1 -maxdepth "${CHECK_DEPTH:-4}" -not -path '*/.git/*' 2>/dev/null |
        awk '{lower=tolower($0); if (lower in seen) print "fault name_clash " seen[lower] " " $0; else seen[lower]=$0}'
}

# The agents' user may write in the folder; nothing is written to find out.
find_write_access() {
    [ -w "$1" ] || echo "fault not_writable $(id -un) $1"
}

main "$@"
