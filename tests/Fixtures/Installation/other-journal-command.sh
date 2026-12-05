#!/bin/sh
# Another journal command: it runs the nearest project's own .journal/journal script.
main() {
    local script
    script=$(find_project_script) || exit 1
    exec "$script" "$@"
}

# Walks up from the working folder to the first folder holding an executable .journal/journal.
find_project_script() {
    local folder
    folder="$(pwd)"
    while [ "$folder" != "/" ]; do
        if [ -x "$folder/.journal/journal" ]; then
            echo "$folder/.journal/journal"
            return 0
        fi
        folder="$(dirname "$folder")"
    done
    echo "no .journal/ here or above" >&2
    exit 1
}

main "$@"
