#!/bin/sh
# Brings the database to the tables of this release. Requests wait only while a table changes, and not at all for a
# release that changes none.
set -u

main() {
    php artisan migrate:status --pending=1 > /dev/null 2>&1 || hold_requests

    # With no table to change it still gives the program that answers hooks its rights in the database.
    php artisan migrate --force --isolated
}

# Lets requests wait until this script ends, however it ends.
hold_requests() {
    trap 'php artisan up > /dev/null 2>&1' EXIT
    php artisan down > /dev/null
}

main "$@"
