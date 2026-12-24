#!/bin/sh
# Runs the command of one tool of a plugin, given as the arguments. FILES holds the plugin's files and INPUT the fields
# the agent gave, both as JSON packed with gzip and base64; WORK_FOLDER is where they go.
set -eu

FOLDER=${WORK_FOLDER:-/tmp}
UNPACK=$(cd "$(dirname "$0")" && pwd)/unpack.php

printf '%s' "${INPUT:?}" | base64 -d | gunzip > "$FOLDER/input.json"
mkdir -p "$FOLDER/plugin"
cd "$FOLDER/plugin"
printf '%s' "${FILES:?}" | base64 -d | gunzip | php "$UNPACK"
exec "$@"
