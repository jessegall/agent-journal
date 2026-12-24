#!/bin/sh
# Stands before the daemon's own program on the path, so it runs inside the network the agents' networks are made in:
# closes what agents' containers may reach, then starts the daemon.
set -eu

. /opt/journal/agents-network.sh

main() {
    local name_server
    name_server=$(read_name_server)
    send_agents_to_their_port
    restrict_agents "$JOURNAL_ADDRESS" 54701 "$name_server" "$AGENTS_RANGE" ""
    fit_packets
    exec /usr/local/bin/dockerd "$@"
}

read_name_server() {
    sed -n 's/^nameserver  *\([0-9.]*\)$/\1/p' /etc/resolv.conf | head -n 1
}

# Agents call the journal at its usual port, and the front door answers them on one of their own with fewer addresses.
send_agents_to_their_port() {
    local bridge
    for bridge in docker0 br+; do
        iptables -t nat -I PREROUTING 1 -i "$bridge" -d "$JOURNAL_ADDRESS" -p tcp --dport 54700 \
            -j DNAT --to-destination "$JOURNAL_ADDRESS:54701"
    done
}

main "$@"
