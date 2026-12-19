#!/bin/sh
# Starts the agents' Docker daemon after closing what agents' containers may reach: the journal's front door with
# the signals Redis beside it, the cluster's DNS and HTTPS outside the cluster, never another address of the cluster or a private range.
set -eu

main() {
    local address
    address=$(cat /run/journal-network/web)
    restrict_agents "$address"
    exec /usr/local/bin/dockerd-entrypoint.sh "$@"
}

restrict_agents() {
    local chain range bridge
    chain="JOURNAL-$(od -An -tx1 -N4 /dev/urandom | tr -d ' \n')"
    iptables -N "$chain"
    iptables -A "$chain" -m conntrack --ctstate ESTABLISHED,RELATED -j ACCEPT
    iptables -A "$chain" -d "$1" -p tcp --dport 54700 -j ACCEPT
    iptables -A "$chain" -d "$1" -p tcp --dport 6379 -j ACCEPT
    iptables -A "$chain" -d "$DNS_ADDRESS" -p udp --dport 53 -j ACCEPT
    iptables -A "$chain" -d "$DNS_ADDRESS" -p tcp --dport 53 -j ACCEPT
    for range in 10.0.0.0/8 172.16.0.0/12 192.168.0.0/16 169.254.0.0/16 100.64.0.0/10 $BLOCKED_RANGES; do
        iptables -A "$chain" -d "$range" -j DROP
    done
    iptables -A "$chain" -p tcp --dport 443 -j ACCEPT
    iptables -A "$chain" -j DROP
    iptables -S DOCKER-USER > /dev/null 2>&1 || iptables -N DOCKER-USER
    for bridge in docker0 br+; do
        iptables -C INPUT -i "$bridge" -j DROP 2> /dev/null || iptables -I INPUT 1 -i "$bridge" -j DROP
        iptables -I DOCKER-USER 1 -i "$bridge" -j "$chain"
    done
}

main "$@"
