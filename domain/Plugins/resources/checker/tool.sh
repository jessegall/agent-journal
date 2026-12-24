#!/bin/sh
# Runs the command of one tool of a plugin, given as the arguments. FILES holds the plugin's files and INPUT the fields
# the agent gave, both as JSON packed with gzip and base64.
set -eu

printf '%s' "${INPUT:?}" | base64 -d | gunzip > /tmp/input.json
mkdir -p /tmp/plugin
cd /tmp/plugin
printf '%s' "${FILES:?}" | base64 -d | gunzip | php /opt/checker/unpack.php
exec "$@"
