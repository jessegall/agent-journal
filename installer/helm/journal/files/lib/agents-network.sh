#!/bin/sh
# Closes what agents' containers may reach, sourced before the agents' Docker daemon starts.

# Lets agents' containers reach the journal's two ports, the name server and each other, and no other private address.
#   restrict_agents <journal address> <journal port> <name server> <agents' own range> <further closed ranges> [outside port] [open addresses]
# An outside port leaves only that one open on the internet. Each open address is <address or range>:<port>.
restrict_agents() {
    local chain range bridge open
    chain="JOURNAL-$(od -An -tx1 -N4 /dev/urandom | tr -d ' \n')"
    iptables -N "$chain"
    iptables -A "$chain" -m conntrack --ctstate ESTABLISHED,RELATED -j ACCEPT
    iptables -A "$chain" -d "$1" -p tcp --dport "$2" -j ACCEPT
    iptables -A "$chain" -d "$1" -p tcp --dport 6379 -j ACCEPT
    iptables -A "$chain" -d "$3" -p udp --dport 53 -j ACCEPT
    iptables -A "$chain" -d "$3" -p tcp --dport 53 -j ACCEPT
    # Docker itself keeps the networks of two agents apart.
    iptables -A "$chain" -d "$4" -j RETURN
    for open in ${7:-}; do
        iptables -A "$chain" -d "${open%:*}" -p tcp --dport "${open##*:}" -j ACCEPT
    done
    for range in 0.0.0.0/8 10.0.0.0/8 100.64.0.0/10 127.0.0.0/8 169.254.0.0/16 172.16.0.0/12 192.168.0.0/16 $5; do
        iptables -A "$chain" -d "$range" -j DROP
    done
    if [ -n "${6:-}" ]; then
        iptables -A "$chain" -p tcp --dport "$6" -j ACCEPT
        iptables -A "$chain" -j DROP
    fi
    iptables -S DOCKER-USER > /dev/null 2>&1 || iptables -N DOCKER-USER
    for bridge in docker0 br+; do
        iptables -C INPUT -i "$bridge" -j DROP 2> /dev/null || iptables -I INPUT 1 -i "$bridge" -j DROP
        iptables -I DOCKER-USER 1 -i "$bridge" -j "$chain"
    done
}
