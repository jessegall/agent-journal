#!/bin/sh

main() {
    printf '%s\n' @EXPIRED@ >&2
    return 1
}

main "$@"
