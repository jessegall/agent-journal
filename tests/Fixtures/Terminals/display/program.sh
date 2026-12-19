#!/bin/sh
# A program that writes started, with KEYS=switch also hidden while the settings show, with KEYS=paste what is pasted,
# with KEYS=request the request the hook leaves for the settings, with KEYS=around what was typed on both sides of the switch key once the settings are left, with KEYS=typing or editing
# a waiting line it leaves for the display and what the display typed with it, and ends with 7 by itself.
case "${KEYS:-none}" in paste | around | typing | editing) stty raw -echo ;; esac
printf 'started\n'
touch "$1/started"
[ "${KEYS:-none}" = request ] && touch "$JOURNAL_DISPLAY_FOLDER/open-settings"
case "${KEYS:-none}" in switch | request)
    until [ -e "$1/settings-shown" ]; do sleep 0.1; done
    printf 'hidden\n'
    touch "$1/written"
    until [ -e "$1/settings-left" ]; do sleep 0.1; done
    sleep 1
    ;;
esac
if [ "${KEYS:-none}" = paste ]; then
    dd bs=4096 count=1 2> /dev/null | tr '\033' '^'
fi
if [ "${KEYS:-none}" = around ]; then
    until [ -e "$1/settings-left" ]; do sleep 0.1; done
    sleep 0.5
    dd bs=4096 count=1 2> /dev/null
    printf '\n'
fi
case "${KEYS:-none}" in
    typing | editing)
        printf 'A message waits.' > "$JOURNAL_DISPLAY_FOLDER/wake-line"
        while [ -e "$JOURNAL_DISPLAY_FOLDER/wake-line" ]; do sleep 0.1; done
        dd bs=4096 count=1 2> /dev/null | tr '\177\r' '<|'
        printf '\n'
        ;;
esac
exit 7
