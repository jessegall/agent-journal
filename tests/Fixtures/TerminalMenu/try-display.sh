#!/bin/sh
# Starts the mock program behind the display, so a person can try F12, typing, a paste and Ctrl-C by hand.
set -u

main() {
    local root
    root=$(cd "$(dirname "$0")/../../.." && pwd)
    sh "$root/domain/Terminals/resources/terminal/lib/terminal-display.sh" sh "$root/tests/Fixtures/TerminalMenu/mock-program.sh"
}

main "$@"
