#!/bin/sh
# Brings the database to the tables of this release. An update with pending migrations keeps requests held through handover.
set -u

main() {
    local result=0
    if php artisan migrate:status --pending=1 > /dev/null 2>&1; then
        php artisan migrate --force --isolated
        return $?
    fi

    hold_requests || return 1
    php artisan migrate --force --isolated || result=$?
    if [ "$result" -eq 0 ] && [ "${JOURNAL_HOLD_AFTER_MIGRATION:-}" = yes ]; then
        trap - EXIT
    fi
    return "$result"
}

# Holds requests and sets a fallback to open them when migration fails.
hold_requests() {
    trap 'php artisan up > /dev/null 2>&1' EXIT
    php artisan down > /dev/null
}

main "$@"
