#!/bin/sh
# Starts the web server of the journal.
set -eu

# As many workers all the time: hooks are answered by Rust, and no request waits in a worker.
WORKERS=4

# A worker starts afresh after this many requests, so what it holds on to never grows without end. A start costs two
# seconds of a processor, and terminals ask hundreds of times a minute.
REQUESTS_LIMIT=5000

exec php artisan octane:frankenphp --host=0.0.0.0 --port=54706 --caddyfile=.docker/app/Caddyfile \
    "--workers=$WORKERS" "--max-requests=$REQUESTS_LIMIT"
