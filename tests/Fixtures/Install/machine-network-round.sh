#!/bin/sh
set -eu

. "$RELEASE/scripts/lib/ports.sh"
. "$RELEASE/scripts/lib/update-requests.sh"
. "$RELEASE/scripts/lib/docker-doors.sh"
. "$RELEASE/scripts/lib/machine-network.sh"

machine_network_ip() { printf '%s\n' 192.168.10.2; }
machine_network_name() { printf '%s\n' Ada.local; }

update_machine_network "$HOME" "$HOME/updates"
