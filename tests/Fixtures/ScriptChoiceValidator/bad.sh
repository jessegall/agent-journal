#!/bin/sh
# Decides itself what a screen's choice does.

main() {
    choice=$(run_one_screen "$1" | jq -r '.key // ""')
    [ "$choice" = install ] && install_docker
}

main "$@"
