#!/bin/sh
# Asks the two questions journal-runner connect asks on its terminal, writes the answers it got, and ends as a
# redeemed connection does.
main() {
    local connect containers
    connect=$(ask "Connect this folder? Type yes to go on: ")
    containers=$(ask "Let them run in Docker? Type yes to allow it, anything else to keep them to your terminal: ")
    printf '%s\n%s\n' "$connect" "$containers" > answers.txt
    exit 2
}

ask() {
    local answer
    printf '%s' "$1" > /dev/tty
    read -r answer < /dev/tty
    printf '%s' "$answer"
}

main "$@"
