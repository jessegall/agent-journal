#!/bin/sh
# Prints the settings of a front door as an update sends them.
set -eu

. "$JOURNAL_TEST_SOURCE/scripts/lib/development-release.sh"
print_door_settings "$DOOR_FOLDER"
