#!/bin/sh
# Writes the routes and types again with those of the extensions, in the image; without one the committed files stay.
set -eu

main() {
    has_extension || return 0
    rm -f resources/js/typescript-transformer-manifest.json
    JOURNAL_WITHOUT_DATABASE=yes php artisan wayfinder:generate --no-ansi
    JOURNAL_WITHOUT_DATABASE=yes php -d memory_limit=512M artisan typescript:transform --no-ansi
}

has_extension() {
    [ -f extensions/installed.json ] || return 1
    jq -e 'any(.extensions[]; (.leftOut // "") == "")' extensions/installed.json > /dev/null
}

main "$@"
