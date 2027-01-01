#!/bin/sh
# Puts each extension that is not left out in the folder of the packages:  place-extensions.sh <extensions> <vendor>
set -eu

main() {
    local from=$1 into=$2 package
    [ -f "$from/installed.json" ] || return 0
    HOME=/dev/null jq -r '.extensions[] | select((.leftOut // "") == "") | .package' "$from/installed.json" > "$from/.to-place"
    while IFS= read -r package; do
        place "$from" "$into" "$package"
    done < "$from/.to-place"
    rm -f "$from/.to-place"
}

# A package is <maker>/<name> in small letters, so it never leads outside the two folders.
place() {
    local from=$1 into=$2 package=$3
    case "$package" in
        */*/* | .* | */.* | *..* | -* | */-* | *[!a-z0-9_./-]* | /* | */) refuse "$package is no package name" ;;
        */*) ;;
        *) refuse "$package is no package name" ;;
    esac
    [ -d "$from/$package" ] || refuse "the files of $package are not here"
    [ ! -e "$into/$package" ] || refuse "$package is a package of the journal already"
    mkdir -p "$into/$package"
    cp -R "$from/$package/." "$into/$package/"
}

refuse() {
    printf 'Extensions: %s.\n' "$1" >&2
    exit 1
}

main "$@"
