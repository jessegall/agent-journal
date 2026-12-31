#!/bin/sh
# Prints "<cgroup bytes> <PHP proportional kilobytes> <PHP processes>" of the container it is piped into.
set -eu

# Prints the proportional kilobytes of one process.
read_share() {
    local folder=$1 total=0 name value rest
    while read -r name value rest; do
        [ "$name" != Pss: ] || total=$((total + value))
    done < "$folder/smaps_rollup"
    echo "$total"
}

main() {
    local folder program current total=0 count=0 share
    for folder in /proc/[0-9]*; do
        read -r program < "$folder/comm" 2>/dev/null || continue
        case $program in php*) ;; *) continue ;; esac
        share=$(read_share "$folder") || continue
        total=$((total + share))
        count=$((count + 1))
    done
    read -r current < /sys/fs/cgroup/memory.current
    echo "$current $total $count"
}

main "$@"
