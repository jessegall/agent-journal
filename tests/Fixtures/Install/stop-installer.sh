#!/bin/sh
# Stands in for a program the installer runs: sends the installer the signal of Ctrl+C, as a user does halfway.
pid=$$
installer=
while [ "${pid:-0}" -gt 1 ]; do
    tr '\0' ' ' < "/proc/$pid/cmdline" | grep -q 'install\.sh' && installer=$pid
    pid=$(sed -n 's/^PPid:[[:space:]]*//p' "/proc/$pid/status")
done
[ -z "$installer" ] || kill -INT "$installer"
exit 1
