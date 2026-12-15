#!/bin/sh
# Lets the menu library run the action the backend named.

main() {
    screen_act "$1"
}

main "$@"
