#!/bin/sh
# Stands in for dpkg on a walked installer's machine: it names the processor as Debian's packages do, and says a Docker
# package is installed only while the walk's Docker is.
set -eu

main() {
    case "${1:-}" in
        -s) [ -x "$HOME/bin/docker" ] ;;
        *) printf 'amd64\n' ;;
    esac
}

main "$@"
