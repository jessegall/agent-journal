#!/bin/sh
# Stands in for a program the installer runs: sends the installer the signal of Ctrl+C, as a user does halfway, and
# does the work of mv when it stands in for that. The installer is the nearest parent that runs install.sh, without the
# shells it forked.
pid=$$
installer=
while [ "${pid:-0}" -gt 1 ]; do
    if tr '\0' ' ' < "/proc/$pid/cmdline" | grep -q 'install\.sh'; then
        installer=$pid
    elif [ -n "$installer" ]; then
        break
    fi
    pid=$(sed -n 's/^PPid:[[:space:]]*//p' "/proc/$pid/status")
done
[ -z "$installer" ] || kill -INT "$installer"
case "$0" in
    */mv) exec /bin/mv "$@" ;;
esac
exit 1
