#!/bin/sh
# Stands in for a driver at rest behind the display: it says which of the counted programs were started while nothing
# changed, in the file the variable STARTED names.
set -u

main() {
    command -p sleep 1
    : > "$STARTED"
    command -p sleep 2.5
    printf 'started:%s\n' "$(command -p paste -sd ' ' - < "$STARTED")"
}

main
