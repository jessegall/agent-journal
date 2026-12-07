#!/bin/sh
# Registers the host supervisor from an independently reviewed package.
set -eu

main() {
    local request installer
    request=${JOURNAL_HOST_REQUEST:?Name the private enrollment request in JOURNAL_HOST_REQUEST.}
    installer=${JOURNAL_HOST_INSTALLER:?Name the independently reviewed host installer in JOURNAL_HOST_INSTALLER.}
    case "$request" in /*) ;; *) exit 64 ;; esac
    case "$installer" in /*/install-host.sh) ;; *) exit 64 ;; esac
    [ -f "$installer" ] && [ ! -L "$installer" ] || exit 64
    sh "$installer" activate "$request"
}

main "$@"
