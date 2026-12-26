#!/bin/sh
# Brings the database to the tables of this release. Requests wait only while a table changes, and not at all for a
# release that changes none.
set -u

if ! php artisan migrate:status --pending=1 > /dev/null 2>&1; then
    trap 'php artisan up > /dev/null 2>&1' EXIT
    php artisan down > /dev/null
fi
# With no table to change it still gives the program that answers hooks its rights in the database.
php artisan migrate --force --isolated
