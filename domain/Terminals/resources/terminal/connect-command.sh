#!/bin/sh
# Journal project launcher for a machine with Journal Connect and no linked project.

main() {
    local folder="${XDG_CONFIG_HOME:-$HOME/.config}/journal/connect"
    [ -s "$folder/machine.json" ] && [ -f "$folder/connect-window.sh" ] || return 1
    case "${1:-}" in
        connect) shift; exec sh "$folder/connect-window.sh" "$folder/machine.json" "$@" ;;
        '') exec sh "$folder/connect-window.sh" "$folder/machine.json" --home ;;
        *) return 1 ;;
    esac
}

main "$@"
