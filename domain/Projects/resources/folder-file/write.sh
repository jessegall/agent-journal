#!/bin/sh
# Puts the input in place of the file $1 while that still has the version $2, "new" for a file that is not there yet, and
# prints the new version; ends with 5 when it has another. Runs on a user's machine, which can be a Mac.
set -eu

main() {
    local file=$1 folder
    folder=$(dirname -- "$file")
    mkdir -p -- "$folder"
    NEW_TEXT=$(mktemp "$folder/.journal-write.XXXXXX")
    trap 'rm -f -- "$NEW_TEXT"' EXIT
    cat > "$NEW_TEXT"
    [ "$(print_version "$file")" = "$2" ] || exit 5
    chmod "$(print_rights "$file")" "$NEW_TEXT"
    mv -f -- "$NEW_TEXT" "$file"
    print_version "$file"
}

print_version() {
    if [ -f "$1" ]; then print_digest < "$1"; else echo new; fi
}

print_digest() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum | cut -c1-64
    else
        shasum -a 256 | cut -c1-64
    fi
}

# The rights of the file, or those of an ordinary new one.
print_rights() {
    if [ -f "$1" ]; then stat -c %a "$1" 2> /dev/null || stat -f %Lp "$1"; else echo 644; fi
}

main "$@"
