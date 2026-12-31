#!/bin/sh

# Says that the command is no longer good, and what to do.

main() {
    printf '%s\n%s\n' @TITLE@ @HINT@ >&2
    return 1
}

main "$@"
