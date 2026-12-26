#!/bin/sh
# Checks the snapshot at FOLDER and prints the report, or runs its arguments as the tool of a plugin. CHANGES holds the
# files that changed, as JSON packed with gzip and base64; READS=files reads only the PHP files of CHANGES, and READS=folders
# prints which folders of the project to check. Exit code 0 is a complete report, 3 an incomplete one, any other none.
set -eu

main() {
    [ "${READS:-}" != folders ] || exec commandments "$@" "${FOLDER:?}"
    [ "$#" -eq 0 ] || exec /opt/checker/tool.sh "$@"

    [ -z "${CHANGES:-}" ] || printf '%s' "$CHANGES" | base64 -d | gunzip > /tmp/changes.json

    if [ "${READS:-project}" = files ]; then
        exec commandments check-source "${FOLDER:?}" --changes=/tmp/changes.json
    fi

    [ -z "${CHANGES:-}" ] || set -- --changes=/tmp/changes.json
    exec commandments check "${FOLDER:?}" "$@" --progress
}

main "$@"
