#!/bin/sh
# The starts of jq that give it no home folder, and a jq . in a comment.
main() {
    HOME=/dev/null jq . "$1"
    printf %s "$1" | HOME=/dev/null jq -r .name
}

main "$@"
