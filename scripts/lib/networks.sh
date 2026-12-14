#!/bin/sh
# Shared by the install scripts: finding an address range no network of this machine uses.
#   . scripts/lib/networks.sh

# Prints the first three numbers of a range of 256 addresses that is free, such as 172.30.209, or fails.
find_free_range() {
    { list_range_candidates; echo used; list_used_ranges; } | awk '
        $1 == "used" { reading_used = 1; next }
        !reading_used { candidates[++count] = $1; next }
        $1 ~ /^[0-9.]+\/[0-9]+$/ { used[++used_count] = $1 }
        END {
            for (number = 1; number <= count; number++) {
                taken = 0
                for (place = 1; place <= used_count; place++) taken += overlaps(candidates[number] ".0/24", used[place])
                if (!taken) { print candidates[number]; exit }
            }
            exit 1
        }
        # Two ranges overlap when their first bits are the same, as many as the wider one has.
        function overlaps(first, second,    one, two, bits, size) {
            split(first, one, "/")
            split(second, two, "/")
            bits = one[2] < two[2] ? one[2] : two[2]
            size = 2 ^ (32 - bits)
            return bits > 0 && int(number_of(one[1]) / size) == int(number_of(two[1]) / size)
        }
        function number_of(address,    parts) {
            split(address, parts, ".")
            return ((parts[1] * 256 + parts[2]) * 256 + parts[3]) * 256 + parts[4]
        }'
}

list_range_candidates() {
    awk 'BEGIN {
        for (number = 209; number < 255; number++) print "172.30." number
        for (number = 0; number < 100; number++) print "10.230." number
    }'
}

# The ranges of Docker's networks and those this machine has a route to, also one a removed network left behind.
list_used_ranges() {
    local network
    docker network ls -q 2> /dev/null | while read -r network; do
        docker network inspect --format '{{range .IPAM.Config}}{{println .Subnet}}{{end}}' "$network" 2> /dev/null
    done
    ip -4 route show 2> /dev/null | awk '{ print $1 }'
}
