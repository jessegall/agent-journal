#!/bin/sh
# Starts the front door over either the files being edited or the configuration of an installed development release.
set -eu

main() {
    set -- run --config /etc/caddy/Caddyfile --adapter caddyfile
    if [ -n "${JOURNAL_RELEASES_FOLDER:-}" ]; then
        set -- "$@" --resume
    else
        set -- "$@" --watch
    fi
    exec caddy "$@"
}

main "$@"
