#!/bin/sh
# Stands in for the settings: they stay until the program wrote behind them.
client=$(cd "$(dirname "$0")" && pwd)
printf 'settings\n' > /dev/tty
touch "$client/settings-shown"
[ "${KEYS:-none}" = around ] || until [ -e "$client/written" ]; do sleep 0.1; done
sleep 0.5
printf 'left\n' > /dev/tty
touch "$client/settings-left"
