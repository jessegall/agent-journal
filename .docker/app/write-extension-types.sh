#!/bin/sh
# Tries the extensions against this code, then writes the routes and types again with those that fit; without one the
# committed files stay.
set -eu

FIT_FILE=bootstrap/cache/extension-fit.json

main() {
    try_extensions
    has_extension || return 0
    rm -f resources/js/typescript-transformer-manifest.json
    JOURNAL_WITHOUT_DATABASE=yes php artisan wayfinder:generate --no-ansi
    JOURNAL_WITHOUT_DATABASE=yes php -d memory_limit=512M artisan typescript:transform --no-ansi
}

# Starting the journal tries each extension and keeps what it says in the file, which the other stages copy. The screens
# of one that does not fit leave the frontend's sources.
try_extensions() {
    mkdir -p bootstrap/cache
    JOURNAL_WITHOUT_DATABASE=yes php artisan list --no-ansi > /dev/null
    [ -f "$FIT_FILE" ] || printf '{}\n' > "$FIT_FILE"
    HOME=/dev/null jq -r 'to_entries[] | select(.value.fault) | .key' "$FIT_FILE" > "$FIT_FILE.unfit"
    while IFS= read -r package; do
        rm -rf "vendor/$package/resources" "vendor/$package/replaces" "vendor/$package"/domain/*/resources
    done < "$FIT_FILE.unfit"
    rm -f "$FIT_FILE.unfit"
}

has_extension() {
    [ -f extensions/installed.json ] || return 1
    HOME=/dev/null jq -e 'any(.extensions[]; (.leftOut // "") == "")' extensions/installed.json > /dev/null
}

main "$@"
