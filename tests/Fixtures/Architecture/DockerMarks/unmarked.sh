#!/bin/sh
# Makes things in Docker, some without the marks the journal gives them.

main() {
    docker run --rm --log-driver none alpine true
    docker run --rm --label "$(print_installation_label)" alpine true
    docker network create checks
    docker volume create kept
    docker run --rm --log-driver none --label "$(print_installation_label)" alpine true
    docker rm -f spare
    docker rm -f --volumes spare
}

main "$@"
