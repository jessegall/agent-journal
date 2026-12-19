#!/bin/sh
# A script that writes what a person reads itself.

main() {
    printf 'The install was stopped. Run the install line again.\n'
    stop_with "$(print_text install.stopped)"
}

fail() { echo "Docker could not be installed: check your connection." >&2; }

main "$@"
