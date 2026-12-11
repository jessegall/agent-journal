#!/bin/sh
# Runs a real terminal menu under a pseudo-terminal whose input comes from a named pipe.
set -u

main() {
    local driver=$1 folder=$2
    export MENU_TEST_DRIVER="$driver" MENU_TEST_FOLDER="$folder"
    script -q -e -c 'sh "$MENU_TEST_DRIVER" "$MENU_TEST_FOLDER"' /dev/null < "$folder/keys"
}

main "$@"
