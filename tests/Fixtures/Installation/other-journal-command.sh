#!/bin/sh
# Another journal command: it runs the nearest project's own .journal/journal script.
dir="$(pwd)"
while [ "$dir" != "/" ]; do
    if [ -x "$dir/.journal/journal" ]; then
        exec "$dir/.journal/journal" "$@"
    fi
    dir="$(dirname "$dir")"
done
echo "no .journal/ here or above" >&2
exit 1
