#!/bin/sh
set -eu

main() {
    php artisan agents:prune-containers --no-interaction
    exec php artisan schedule:work --no-interaction
}

main "$@"
