#!/bin/sh
# Stands in for dpkg on a walked installer's machine: it names the processor as Debian's packages do, and nothing more.
set -eu

main() {
    printf 'amd64\n'
}

main "$@"
