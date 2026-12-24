#!/bin/sh
# Reads the memory of this computer, which the journal cannot see from its containers.

# All the memory in bytes, and whether the computer is short of it now, as total=<bytes>,short=<yes or no>; nothing on a
# system that does not tell it. A Mac says itself when it is short, but warns while half of its memory is free, so a
# warning counts only below 30 percent. Linux is short when a twelfth or less can still be used.
machine_memory() {
    local total level free
    if total=$(sysctl -n hw.memsize 2> /dev/null) && [ -n "$total" ]; then
        level=$(sysctl -n kern.memorystatus_vm_pressure_level 2> /dev/null) || level=1
        free=$(sysctl -n kern.memorystatus_level 2> /dev/null) || free=0
        if [ "$level" -ge 4 ] || { [ "$level" -ge 2 ] && [ "${free:-0}" -lt 30 ]; }; then
            printf 'total=%s,short=yes\n' "$total"
        else
            printf 'total=%s,short=no\n' "$total"
        fi
    elif [ -r /proc/meminfo ]; then
        awk '
            $1 == "MemTotal:" { total = $2 }
            $1 == "MemAvailable:" { available = $2 }
            END { if (total > 0) printf "total=%.0f,short=%s\n", total * 1024, (available * 12 <= total) ? "yes" : "no" }
        ' /proc/meminfo
    fi
}
