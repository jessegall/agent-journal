#!/bin/sh
# Closes what agents' containers may reach, sourced before the agents' Docker daemon starts.

# The rules of the addresses that are open for one container each.
OPEN_CHAIN=JOURNAL-OPEN
# The rules of what the pod's own containers reach.
POD_CHAIN=JOURNAL-POD
# What the journal writes on an agent's container: the addresses its profile names, such as "203.0.113.7:22 db.example.com:5432".
# An annotation and not a label, because a container also takes the labels of its image, and agents build images.
OPEN_ANNOTATION=journal.open-addresses

# Lets agents' containers reach the journal's two ports, the name server and each other, and no other private address.
#   restrict_agents <journal address> <journal port> <name server> <agents' own range> <further closed ranges> [outside port]
# An outside port leaves only that one open on the internet, with the addresses open for one container (keep_addresses_open).
restrict_agents() {
    local chain range bridge
    chain="JOURNAL-$(od -An -tx1 -N4 /dev/urandom | tr -d ' \n')"
    iptables -N "$chain"
    iptables -A "$chain" -m conntrack --ctstate ESTABLISHED,RELATED -j ACCEPT
    iptables -A "$chain" -d "$1" -p tcp --dport "$2" -j ACCEPT
    iptables -A "$chain" -d "$1" -p tcp --dport 6379 -j ACCEPT
    iptables -A "$chain" -d "$3" -p udp --dport 53 -j ACCEPT
    iptables -A "$chain" -d "$3" -p tcp --dport 53 -j ACCEPT
    # Docker itself keeps the networks of two agents apart.
    iptables -A "$chain" -d "$4" -j RETURN
    for range in $(list_private_ranges) $5; do
        iptables -A "$chain" -d "$range" -j DROP
    done
    if [ -n "${6:-}" ]; then
        # After the closed ranges, so a name that leads to one of them opens nothing.
        iptables -N "$OPEN_CHAIN" 2> /dev/null || iptables -F "$OPEN_CHAIN"
        iptables -A "$chain" -j "$OPEN_CHAIN"
        iptables -A "$chain" -p tcp --dport "$6" -j ACCEPT
        iptables -A "$chain" -j DROP
    fi
    iptables -S DOCKER-USER > /dev/null 2>&1 || iptables -N DOCKER-USER
    for bridge in docker0 br+; do
        iptables -C INPUT -i "$bridge" -j DROP 2> /dev/null || iptables -I INPUT 1 -i "$bridge" -j DROP
        iptables -I DOCKER-USER 1 -i "$bridge" -j "$chain"
    done
}

# Keeps each connection within what the smallest network on its way takes. The network of a cluster often takes less
# than the 1500 bytes of a container, and a large answer that does not fit can stay away for good.
fit_packets() {
    set -- FORWARD -p tcp --tcp-flags SYN,RST SYN -j TCPMSS --clamp-mss-to-pmtu
    iptables -t mangle -C "$@" 2> /dev/null || iptables -t mangle -A "$@" ||
        # A line in the log of the container, which has no texts file.
        echo 'Packets keep their size: this kernel cannot change it' >&2
}

list_private_ranges() {
    printf '%s\n' 0.0.0.0/8 10.0.0.0/8 100.64.0.0/10 127.0.0.0/8 169.254.0.0/16 172.16.0.0/12 192.168.0.0/16
}

# Keeps the pod's own containers to one port outside, since a network policy cannot tell them from the agents behind them.
# The cluster's own addresses are left to the network policies.
#   restrict_pod <outside port> <journal address> <name server> <further ranges of the cluster>
restrict_pod() {
    local range
    iptables -N "$POD_CHAIN" 2> /dev/null || iptables -F "$POD_CHAIN"
    iptables -A "$POD_CHAIN" -m conntrack --ctstate ESTABLISHED,RELATED -j RETURN
    for range in "$2" "$3" $(list_private_ranges) $4; do
        iptables -A "$POD_CHAIN" -d "$range" -j RETURN
    done
    iptables -A "$POD_CHAIN" -p tcp --dport "$1" -j RETURN
    iptables -A "$POD_CHAIN" -j DROP
    iptables -C OUTPUT -j "$POD_CHAIN" 2> /dev/null || iptables -I OUTPUT 1 -j "$POD_CHAIN"
}

# Follows the agents' containers for as long as their daemon runs: opens what a container may reach when it starts and closes
# it when it stops. It begins with those that run already, and again whenever the daemon was away.
keep_addresses_open() {
    local since container event
    while :; do
        since=$(date +%s)
        iptables -F "$OPEN_CHAIN" || :
        docker ps --quiet --no-trunc 2> /dev/null | while read -r container; do
            open_addresses_of "$container" || :
        done
        docker events --since "$since" --filter type=container --filter event=start --filter event=die \
            --format '{{.Action}} {{.Actor.ID}}' 2> /dev/null | while read -r event container; do
            follow_container "$event" "$container" || :
        done
        sleep 1
    done
}

follow_container() {
    close_addresses_of "$2"
    [ "$1" != start ] || open_addresses_of "$2"
}

# Opens the addresses for the container alone, known by its address and its network card together: the next container may
# get the same address, never the same card. A name is looked up here, once, and every address it has then is opened.
open_addresses_of() {
    local open source address port
    open=$(docker inspect --format "{{index .HostConfig.Annotations \"$OPEN_ANNOTATION\"}}" "$1") || return 0
    [ -n "$open" ] || return 0
    source=$(docker inspect --format '{{range .NetworkSettings.Networks}}{{.IPAddress}} {{.MacAddress}}{{end}}' "$1")
    printf '%s\n' "$open" | tr ' ' '\n' | while IFS=: read -r address port; do
        iptables -A "$OPEN_CHAIN" -s "${source% *}" -m mac --mac-source "${source#* }" -d "$address" -p tcp --dport "$port" \
            -m comment --comment "$1" -j ACCEPT || echo "Stays closed for $1: $address port $port" >&2
    done
}

close_addresses_of() {
    local rule
    iptables -S "$OPEN_CHAIN" | sed -n "/$1/s/^-A //p" | while read -r rule; do
        # shellcheck disable=SC2086
        iptables -D $rule
    done
}
