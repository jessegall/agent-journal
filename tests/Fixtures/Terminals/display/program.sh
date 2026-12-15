#!/bin/sh
# A program that writes started, with KEYS=switch also hidden while the settings show, with KEYS=paste what is pasted,
# with KEYS=around what was typed on both sides of the switch key once the settings are left, and
# ends with 7 by itself.
case "${KEYS:-none}" in paste | around) stty raw -echo ;; esac
printf 'started\n'
touch "$1/started"
if [ "${KEYS:-none}" = switch ]; then
    until [ -e "$1/settings-shown" ]; do sleep 0.1; done
    printf 'hidden\n'
    touch "$1/written"
    until [ -e "$1/settings-left" ]; do sleep 0.1; done
    sleep 1
fi
if [ "${KEYS:-none}" = paste ]; then
    dd bs=4096 count=1 2> /dev/null | tr '\033' '^'
fi
if [ "${KEYS:-none}" = around ]; then
    until [ -e "$1/settings-left" ]; do sleep 0.1; done
    sleep 0.5
    dd bs=4096 count=1 2> /dev/null
    printf '\n'
fi
exit 7
