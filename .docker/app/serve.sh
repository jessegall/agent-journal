#!/bin/sh
# Starts the web server of the journal.
set -eu

# A worker starts afresh after this many requests, so what it holds on to never grows without end. A start costs two
# seconds of a processor, and terminals ask hundreds of times a minute.
REQUESTS_LIMIT=5000

main() {
    exec php artisan octane:frankenphp --host=0.0.0.0 --port=54706 --caddyfile=.docker/app/Caddyfile \
        "--workers=$(count_workers)" "--max-requests=$REQUESTS_LIMIT"
}

# Two workers for each processor, as FrankenPHP takes by itself, but eight at most: it adds more under load by itself.
count_workers() {
    local workers=$(($(nproc) * 2))
    [ "$workers" -le 8 ] || workers=8
    printf '%s\n' "$workers"
}

main "$@"
