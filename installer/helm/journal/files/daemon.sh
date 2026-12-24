#!/bin/sh
# Starts the agents' Docker daemon after closing what agents' containers may reach: the journal's front door with
# the signals Redis beside it, the cluster's DNS and HTTPS outside the cluster, never another address of the cluster or a
# private range. What a profile may reach besides is opened for each of its agents' containers alone.
set -eu

. /opt/journal/agents-network.sh

main() {
    local address
    address=$(cat /run/journal-network/web)
    restrict_agents "$address" 54700 "$DNS_ADDRESS" "$AGENTS_RANGE" "$BLOCKED_RANGES" 443
    restrict_pod 443 "$address" "$DNS_ADDRESS" "$BLOCKED_RANGES"
    fit_packets
    keep_addresses_open &
    exec /usr/local/bin/dockerd-entrypoint.sh "$@"
}

main "$@"
