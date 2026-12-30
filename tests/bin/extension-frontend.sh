#!/bin/sh
# Runs frontend tests with native dependencies kept on the container's own volume.
set -eu

native_packages_ready() {
    node_modules/.bin/vp --version && node --input-type=module -e 'await import("vite")'
}

main() {
    if ! native_packages_ready; then
        if [ "${JOURNAL_CONTAINER_NODE_MODULES:-}" != 1 ] || ! mountpoint -q node_modules; then
            echo 'Frontend dependencies need a container node_modules volume.' >&2
            exit 1
        fi

        npm ci --no-audit --no-fund
        native_packages_ready
    fi

    exec node_modules/.bin/vp test run
}

main "$@"
