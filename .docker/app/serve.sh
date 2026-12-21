#!/bin/sh
# Starts the web server of the journal with two workers for each processor, as FrankenPHP does by itself, but never more
# than half of the most threads it may have: it refuses to start with more workers than threads, which a machine with
# many processors would ask for.
set -eu

workers=$(($(nproc) * 2))
most=$((OCTANE_MAX_THREADS / 2))
[ "$workers" -le "$most" ] || workers=$most

exec php artisan octane:frankenphp --host=0.0.0.0 --port=54706 --caddyfile=.docker/app/Caddyfile "--workers=$workers"
