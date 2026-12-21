#!/bin/sh
# Brings the database to the tables of this release. Requests wait only while a table changes, and not at all for a
# release that changes none.
set -u

! php artisan migrate:status --pending=1 > /dev/null 2>&1 || exit 0
trap 'php artisan up > /dev/null 2>&1' EXIT
php artisan down > /dev/null
php artisan migrate --force --isolated
