#!/bin/sh
# Checks the files that CHANGES names, as JSON packed with gzip and base64, in the snapshot at FOLDER, and prints the checker's report. The exit code
# is the checker's: 0 for a complete report, 3 for an incomplete one, anything else for none. With arguments it runs those as the tool of a plugin.
set -eu

[ "$#" -eq 0 ] || exec /opt/checker/tool.sh "$@"

printf '%s' "${CHANGES:?}" | base64 -d | gunzip > /tmp/changes.json
exec commandments check-source "${FOLDER:?}" --changes=/tmp/changes.json
