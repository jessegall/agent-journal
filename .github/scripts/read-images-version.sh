#!/bin/sh
# Says which version of the images the pushed commit releases, and whether it still has to be built:
#   read-images-version.sh <output file>
set -eu

main() {
    local version latest
    version=$(jq -er '
        select(keys == ["version"]) | .version | select(test("^(0|[1-9][0-9]*)\\.(0|[1-9][0-9]*)\\.(0|[1-9][0-9]*)$"))
    ' installer/images-version.json)
    printf 'version=%s\n' "$version" >> "$1"

    # A release that stands is never replaced.
    if git show-ref --verify --quiet "refs/tags/images-$version"; then
        printf 'build=false\n' >> "$1"
        return
    fi

    latest=$(git for-each-ref --sort=-version:refname --count=1 --format='%(refname:strip=2)' 'refs/tags/images-*')
    if [ -n "$latest" ] && ! jq -en --arg version "$version" --arg latest "${latest#images-}" '
        def parts: split(".") | map(tonumber);
        ($version | parts) > ($latest | parts)
    ' > /dev/null; then
        printf 'The images version must be higher than %s.\n' "$latest" >&2
        return 1
    fi

    printf 'build=true\n' >> "$1"
}

main "$@"
