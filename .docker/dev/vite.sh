#!/bin/sh
# Runs the frontend dev server in development, with the packages package-lock.json names: it installs them when the
# lock changed since they were last installed, at the start and whenever an update brings a new lock, then starts the
# server again.
set -eu

# Where the lock the packages were last installed from is kept, inside the server's own packages.
INSTALLED_LOCK=node_modules/.installed-lock

main() {
    local server
    install_packages
    npm run dev &
    server=$!
    trap 'kill "$server" 2> /dev/null || :; exit 0' TERM INT

    while true; do
        sleep "${POLL_SECONDS:-2}"

        if ! kill -0 "$server" 2> /dev/null || ! is_installed; then
            kill "$server" 2> /dev/null || :
            wait "$server" 2> /dev/null || :
            install_packages
            npm run dev &
            server=$!
        fi
    done
}

# Whether the packages were installed from the lock as it stands.
is_installed() {
    cmp -s package-lock.json "$INSTALLED_LOCK"
}

# Installs the packages of the lock when they were not installed from it, and remembers it.
install_packages() {
    if is_installed; then
        return
    fi

    npm ci --no-audit --no-fund
    cp package-lock.json "$INSTALLED_LOCK"
}

main "$@"
