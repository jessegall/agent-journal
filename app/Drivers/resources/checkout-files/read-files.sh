#!/bin/sh
# Reads FILE of the folder at CHECKOUT (MODE read), or lists the files named NAME in its FOLDERS (MODE list), never
# leaving it. Prints file, missing, too_large, too_many or outside first; the file or the paths follow that line.
set -eu

main() {
    local root
    root=$(cd "$CHECKOUT" && pwd -P)
    case "$MODE" in
        read) read_file "$root" "$FILE" ;;
        list) list_files "$root" ;;
    esac
}

# The file as it is, when it lies inside the folder and is not too large.
read_file() {
    local path
    path=$(readlink -f "$1/$2") || { echo missing; return 0; }
    is_inside "$1" "$path" || { echo outside; return 0; }
    [ -f "$path" ] || { echo missing; return 0; }
    [ "$(stat -c %s "$path")" -le "$BYTES_LIMIT" ] || { echo too_large; return 0; }
    echo file
    cat "$path"
}

# The paths of the files named NAME in each folder of FOLDERS and one level below, one per line.
list_files() {
    local folder paths
    paths=$(for folder in $FOLDERS; do find_named "$1" "$folder"; done)
    [ "$(printf '%s' "$paths" | grep -c .)" -le "$FILES_LIMIT" ] || { echo too_many; return 0; }
    echo file
    [ -z "$paths" ] || printf '%s\n' "$paths"
}

# The files named NAME in one folder of the checkout, as paths from it; links are not followed.
find_named() {
    local folder path
    folder=$(readlink -f "$1/$2") || return 0
    is_inside "$1" "$folder" || return 0
    [ -d "$folder" ] || return 0
    find "$folder" -mindepth 1 -maxdepth 2 -name "$NAME" -type f | while read -r path; do
        printf '%s\n' "${path#"$1"/}"
    done
}

# Whether the path is the root or lies under it.
is_inside() {
    case "$2" in
        "$1" | "$1"/*) return 0 ;;
        *) return 1 ;;
    esac
}

main "$@"
