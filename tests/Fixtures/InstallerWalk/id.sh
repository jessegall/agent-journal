#!/bin/sh
# Stands in for id on a walked installer's machine: the user is tester, number 1000, who needs sudo to change the system.
set -eu

main() {
    case "${1:-}" in
        -u) printf '1000\n' ;;
        -un | -nu) printf 'tester\n' ;;
        *) printf 'uid=1000(tester) gid=1000(tester) groups=1000(tester)\n' ;;
    esac
}

main "$@"
