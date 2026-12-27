#!/bin/sh
# Reads the memory of this machine, which the journal cannot see from its containers.

# All the memory in bytes, and whether the machine is short of it now, as total=<bytes>,short=<yes or no>; nothing on a
# system that does not tell it. A Mac says itself when it is short, but warns while half of its memory is free, so a
# warning counts only below 30 percent. Linux is short when a twelfth or less can still be used.
machine_memory() {
    local total level free
    if total=$(sysctl -n hw.memsize 2> /dev/null) && [ -n "$total" ]; then
        level=$(sysctl -n kern.memorystatus_vm_pressure_level 2> /dev/null) || level=1
        free=$(sysctl -n kern.memorystatus_level 2> /dev/null) || free=0
        if [ "${1:-}" = values ]; then
            printf '%s %s\n' "$total" "$((total * free / 100))"
            return 0
        fi
        if [ "$level" -ge 4 ] || { [ "$level" -ge 2 ] && [ "${free:-0}" -lt 30 ]; }; then
            printf 'total=%s,short=yes\n' "$total"
        else
            printf 'total=%s,short=no\n' "$total"
        fi
    elif [ -r /proc/meminfo ]; then
        linux_memory "${1:-}" < /proc/meminfo
    fi
}

# The same from what Linux says of its memory, which stands in kilobytes on the input.
linux_memory() {
    local name amount total=0 available=0 short=no
    while read -r name amount _; do
        case $name in
            MemTotal:) total=$((amount * 1024)) ;;
            MemAvailable:) available=$((amount * 1024)) ;;
        esac
    done
    [ "$total" -gt 0 ] || return 0
    if [ "${1:-}" = values ]; then
        printf '%s %s\n' "$total" "$available"
        return 0
    fi
    [ "$((available * 12))" -gt "$total" ] || short=yes
    printf 'total=%s,short=%s\n' "$total" "$short"
}
