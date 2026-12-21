#!/bin/sh
# Starts the web server of the journal with two workers for each processor, as FrankenPHP does by itself, but with four at
# most: it adds more under load by itself, and sixteen that start at once made it crash on a machine with 32 processors.
set -eu

workers=$(($(nproc) * 2))
[ "$workers" -le 4 ] || workers=4

exec php artisan octane:frankenphp --host=0.0.0.0 --port=54706 --caddyfile=.docker/app/Caddyfile "--workers=$workers"
