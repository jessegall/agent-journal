#!/bin/sh
# Makes everything tied to this development checkout ready before starting the new server.
set -eu

main() {
    renice -n 19 -p $$ >/dev/null
    mkdir -p bootstrap/cache/views
    composer dump-autoload --quiet
    sh .docker/dev/page-files.sh build "$1"
    sh .docker/dev/page-files.sh serve
    php artisan data:cache-structures
    php artisan journal:record-build-values
}

main "$@"
