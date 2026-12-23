#!/bin/sh
# Starts the web server of the journal with two workers for each processor, as FrankenPHP does by itself, but with
# eight at most: it adds more under load by itself, and sixteen that start at once made it crash on a machine with 32 processors.
set -eu

workers=$(($(nproc) * 2))
[ "$workers" -le 8 ] || workers=8

# A worker starts afresh after this many requests, so what it holds on to never grows without end. A start costs two
# seconds of a processor, and terminals ask hundreds of times a minute.
requests=5000

exec php artisan octane:frankenphp --host=0.0.0.0 --port=54706 --caddyfile=.docker/app/Caddyfile \
    "--workers=$workers" "--max-requests=$requests"
