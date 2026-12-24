#!/bin/sh
# Divides the memory of this machine for a development journal, whose own updater runs inside Docker and so can not
# restart it. Runs as a service on the machine, on macOS a file in ~/Library/LaunchAgents; once runs a round:
#   sh scripts/machine.sh <folder of the journal> <updates folder> [once]
set -eu

. "$(dirname "$0")/lib/docker-memory.sh"

while :; do
    divide_memory "$1" "$2"
    [ "${3:-}" != once ] || exit 0
    sleep 10
done
