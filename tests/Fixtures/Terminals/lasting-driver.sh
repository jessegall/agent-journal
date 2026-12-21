#!/bin/sh
# A driver that never ends by itself: writes its process number in the file, then waits.
# Usage: lasting-driver.sh <file>
printf '%s' "$$" > "$1.new"
mv "$1.new" "$1"
exec tail -f /dev/null
