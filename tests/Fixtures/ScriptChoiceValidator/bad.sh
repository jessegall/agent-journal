#!/bin/sh
# Decides itself what a screen's choice does.

main() {
    choice=$(screen_run "$1" | jq -r '.key // ""')
    [ "$choice" = install ] && install_docker
}

main "$@"
