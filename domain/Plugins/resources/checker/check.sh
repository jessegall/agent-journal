#!/bin/sh
# Checks the snapshot at FOLDER and prints the checker's report, and how far it is on standard error. CHANGES holds the files
# that changed, as JSON packed with gzip and base64; without it every file counts. With READS=files it reads only the PHP
# files of CHANGES, else the whole project. The exit code is the checker's: 0 for a complete report, 3 for an incomplete
# one, anything else for none. With arguments it runs those as the tool of a plugin.
set -eu

main() {
    [ "$#" -eq 0 ] || exec /opt/checker/tool.sh "$@"

    [ -z "${CHANGES:-}" ] || printf '%s' "$CHANGES" | base64 -d | gunzip > /tmp/changes.json

    if [ "${READS:-project}" = files ]; then
        exec commandments check-source "${FOLDER:?}" --changes=/tmp/changes.json
    fi

    [ -z "${CHANGES:-}" ] || set -- --changes=/tmp/changes.json
    exec commandments check "${FOLDER:?}" "$@" --progress
}

main "$@"
