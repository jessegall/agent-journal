#!/bin/sh
# Checks the folder mounted at FOLDER (/folder) without changing anything in it, and prints one line per finding:
#   identity <device:inode>, then fault <code> <detail> for each fault that stops it from being used; a path in a
#   detail names the folder as SHOWN_FOLDER, the folder's place on the server.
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
    [ "$(cd "$1" && pwd -P)" = "$1" ] || echo "fault link $(show_path "$(cd "$1" && pwd -P)")"
}

# Another disk mounted inside the folder, whose files the journal would reach too.
find_mounts() {
    local id parent device root mount rest
    while read -r id parent device root mount rest; do
        case $mount in
            "$1"/*) echo "fault mount $(show_path "$mount")" ;;
        esac
    done < /proc/self/mountinfo
}

# A Git folder that lies elsewhere, named by a .git file.
find_outside_git() {
    [ -f "$1/.git" ] || return 0
    echo "fault outside_git $(sed -n 's/^gitdir: //p' "$1/.git" | head -n 1)"
}

# Two names that differ only in their capitals, which some disks keep as one file.
find_name_clashes() {
    local tab
    tab=$(printf '\t')
    find -H "$1" -mindepth 1 -maxdepth "${CHECK_DEPTH:-4}" -not -path '*/.git/*' 2>/dev/null |
        sed 'h; y/ABCDEFGHIJKLMNOPQRSTUVWXYZ/abcdefghijklmnopqrstuvwxyz/; G; s/\n/	/' |
        env LC_ALL=C sort -s -t "$tab" -k 1,1 | print_name_clashes
}

# Each path whose name in small letters, before it on its line, an earlier path already had, with that earlier path.
print_name_clashes() {
    local lower path previous= first= tab
    tab=$(printf '\t')
    while IFS=$tab read -r lower path; do
        if [ "$lower" = "$previous" ]; then
            echo "fault name_clash $(show_path "$first") $(show_path "$path")"
        else
            previous=$lower
            first=$path
        fi
    done
}

# The agents' user may write in the folder; nothing is written to find out.
find_write_access() {
    [ -w "$1" ] || echo "fault not_writable $(id -u) $(show_path "$1")"
}

# The path as it is on the server: a path in the mounted folder starts with SHOWN_FOLDER, any other stays as it is.
show_path() {
    local mounted=${FOLDER:-/folder}
    case "$1" in
        "$mounted" | "$mounted"/*) printf '%s' "${SHOWN_FOLDER:-$mounted}${1#"$mounted"}" ;;
        *) printf '%s' "$1" ;;
    esac
}

main "$@"
