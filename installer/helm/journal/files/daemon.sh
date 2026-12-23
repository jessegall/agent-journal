#!/bin/sh
# Starts the agents' Docker daemon after closing what agents' containers may reach: the journal's front door with
# the signals Redis beside it, the cluster's DNS and HTTPS outside the cluster, and the
# addresses the installation opens for them; never another address of the cluster or a private range.
set -eu

. /opt/journal/agents-network.sh

main() {
    local address
    address=$(cat /run/journal-network/web)
    restrict_agents "$address" 54700 "$DNS_ADDRESS" "$AGENTS_RANGE" "$BLOCKED_RANGES" 443 "$OPEN_ADDRESSES"
    exec /usr/local/bin/dockerd-entrypoint.sh "$@"
}

main "$@"
