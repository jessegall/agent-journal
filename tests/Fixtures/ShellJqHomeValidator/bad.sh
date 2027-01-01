#!/bin/sh
# Starts of jq that read a home folder.
main() {
    jq . "$1"
    printf %s "$1" | jq -r .name
    HOME=/tmp jq . "$1"
}

main "$@"
