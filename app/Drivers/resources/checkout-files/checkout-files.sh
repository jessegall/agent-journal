#!/bin/sh
# Reads FILE of the folder at CHECKOUT (MODE read; with IMPORTED yes a private file, one of PRIVATE_FILES, is refused),
# lists the files named NAME in its FOLDERS (MODE list), prints what the folder holds (MODE contents), or replaces FILE
# with INCOMING while it still hashes to SEEN_HASH (MODE replace), never leaving the folder. Prints the outcome first.
set -eu

main() {
    local root
    root=$(cd "$CHECKOUT" && pwd -P)
    case "$MODE" in
        read) read_file "$root" "$FILE" ;;
        list) list_files "$root" ;;
        contents) print_contents "$root" ;;
        replace) replace_file "$root" "$FILE" ;;
    esac
}

# The file replaced by the incoming text in one step, when it still holds the text the caller saw.
replace_file() {
    local path
    case "$2" in *..*) echo outside; return 0 ;; esac
    path=$(readlink -f "$1/$2") || path="$1/$2"
    is_inside "$1" "$path" || { echo outside; return 0; }
    [ "$(hash_of "$path")" = "$SEEN_HASH" ] || { echo changed; return 0; }
    mkdir -p "$(dirname "$path")"
    cat "$INCOMING" > "$path.journal-new"
    mv "$path.journal-new" "$path"
    echo written
}

# The sha256 of the file's text; that of an empty text for a file that does not exist.
hash_of() {
    if [ -f "$1" ]; then sha256sum "$1"; else printf '' | sha256sum; fi | cut -d ' ' -f 1
}

# The file as it is, when it lies inside the folder and is not too large.
read_file() {
    local path
    path=$(readlink -f "$1/$2") || { echo missing; return 0; }
    is_inside "$1" "$path" || { echo outside; return 0; }
    [ -f "$path" ] || { echo missing; return 0; }
    if [ "${IMPORTED:-}" = yes ] && is_private "$1" "$path"; then
        echo private
        return 0
    fi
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

# One hash over the path, size and time of every file, then the bytes and the name of each entry of the folder.
print_contents() {
    local entry
    echo file
    cd "$1"
    find . ! -type d -exec stat -c '%n %s %Y' {} + | sort | sha256sum | cut -d ' ' -f 1
    find . -mindepth 1 -maxdepth 1 | sort | while read -r entry; do
        printf '%s %s\n' "$(bytes_of "$entry")" "${entry#./}"
    done
}

# The bytes of a file, or of all files in a folder together.
bytes_of() {
    find "$1" ! -type d -exec stat -c %s {} + | sum_numbers
}

# The sum of the numbers read from standard input, one a line.
sum_numbers() {
    local number total=0
    while read -r number; do
        total=$((total + number))
    done
    printf '%s\n' "$total"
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

# Whether the file, by its real path, is one no import may read: a private file of the program, one to a line in
# PRIVATE_FILES, the .journal folder or a file Git ignores.
is_private() {
    printf '%s\n' "${PRIVATE_FILES:-}" | grep -qxF -e "${2##*/}" && return 0
    case "$2" in
        "$1"/.journal/*) return 0 ;;
    esac
    git -C "$1" -c safe.directory='*' check-ignore -q -- "${2#"$1"/}" 2> /dev/null
}

# Whether the path is the root or lies under it.
is_inside() {
    case "$2" in
        "$1" | "$1"/*) return 0 ;;
        *) return 1 ;;
    esac
}

main "$@"
