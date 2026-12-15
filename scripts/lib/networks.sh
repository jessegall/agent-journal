#!/bin/sh
# Shared by the install scripts: finding an address range no network of this machine uses.
#   . scripts/lib/networks.sh

# Prints the first three numbers of a range of 256 addresses that is free, such as 172.30.209, or fails.
find_free_range() {
    local used candidate
    used=$(list_used_ranges)
    for candidate in $(list_range_candidates); do
        if range_is_free "$candidate" "$used"; then
            printf '%s\n' "$candidate"
            return 0
        fi
    done
    return 1
}

list_range_candidates() {
    local number=209
    while [ "$number" -lt 255 ]; do
        printf '172.30.%d\n' "$number"
        number=$((number + 1))
    done
    number=0
    while [ "$number" -lt 100 ]; do
        printf '10.230.%d\n' "$number"
        number=$((number + 1))
    done
}

# Whether the range of 256 addresses overlaps none of the ranges, one a line: two ranges overlap when their first bits
# are the same, as many as the wider one has.
range_is_free() {
    local rest candidate first second third fourth bits size
    rest=${1#*.}
    candidate=$(( ((${1%%.*} * 256 + ${rest%%.*}) * 256 + ${rest#*.}) * 256 ))
    while IFS=./ read -r first second third fourth bits rest; do
        all_numbers "$first" "$second" "$third" "$fourth" "$bits" && [ -z "$rest" ] || continue
        [ "$bits" -lt 24 ] || bits=24
        [ "$bits" -gt 0 ] || continue
        size=$((1 << (32 - bits)))
        [ $(( (((first * 256 + second) * 256 + third) * 256 + fourth) / size )) -ne $((candidate / size)) ] || return 1
    done << RANGES
$2
RANGES
    return 0
}

all_numbers() {
    local value
    for value in "$@"; do
        case $value in
            '' | *[!0-9]*) return 1 ;;
        esac
    done
}

# The ranges of Docker's networks and those this machine has a route to, also one a removed network left behind.
list_used_ranges() {
    local network
    docker network ls -q 2> /dev/null | while read -r network; do
        docker network inspect --format '{{range .IPAM.Config}}{{println .Subnet}}{{end}}' "$network" 2> /dev/null
    done
    ip -4 route show 2> /dev/null | cut -d ' ' -f 1
}
