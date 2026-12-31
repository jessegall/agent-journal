#!/bin/sh
set -eu

. "$RELEASE/scripts/lib/update-requests.sh"
. "$RELEASE/scripts/lib/docker-doors.sh"
. "$RELEASE/scripts/lib/machine-network.sh"
. "$RELEASE/scripts/lib/network-address.sh"
. "$RELEASE/scripts/lib/settings.sh"

machine_network_ip() { printf '%s\n' "$NETWORK_IP"; }

update_network_address "$HOME" "$HOME/updates"
