#!/bin/sh
# Stops the build when the page files miss a page of an extension that fits, as its address would open blank.
set -eu

FIT_FILE=bootstrap/cache/extension-fit.json
PAGE_FILES=public/build/manifest.json

main() {
    missing=$(missing_pages)
    [ -n "$missing" ] || return 0
    printf '%s\n%s\n' 'The page files miss these pages of an extension:' "$missing" >&2
    exit 1
}

missing_pages() {
    extension_pages | HOME=/dev/null jq -n -R -r --slurpfile built "$PAGE_FILES" '[inputs] - ($built[0] | keys) | .[]'
}

# Each page of every extension that fits, by its path in the project.
extension_pages() {
    HOME=/dev/null jq -r 'to_entries[] | select(.value.fault | not) | .key' "$FIT_FILE" | while IFS= read -r package; do
        for folder in "vendor/$package/resources/js/pages" "vendor/$package"/domain/*/resources/js/pages; do
            [ ! -d "$folder" ] || find "$folder" -name '*.vue'
        done
    done
}

main "$@"
