#!/bin/sh
# Does on this machine what a development journal can not do from inside Docker: divides the memory, and reports what the
# services do and which sign-ins programs keep. Runs as a service, on macOS a file in ~/Library/LaunchAgents; once runs a round:
#   sh scripts/machine.sh <folder of the journal> <updates folder> [once]
set -eu

. "$(dirname "$0")/lib/docker-memory.sh"
. "$(dirname "$0")/lib/service-report.sh"
. "$(dirname "$0")/lib/found-sign-ins.sh"
. "$(dirname "$0")/lib/machine-network.sh"
. "$(dirname "$0")/lib/network-address.sh"

# The rounds of ten seconds between two reports: often enough for the journal, which calls one of a minute ago old.
ROUNDS_PER_REPORT=3

main() {
    local round=0 digest
    digest=$(print_digest)
    while :; do
        divide_memory "$1" "$2"
        [ $((round % ROUNDS_PER_REPORT)) -ne 0 ] || write_service_report "$1" "$2"
        write_found_sign_ins "$1" "$2" || :
        update_machine_network "$1" "$2" || :
        update_network_address "$1" "$2" || :
        [ "${3:-}" != once ] || return 0
        round=$((round + 1))
        sleep 10
        # An update replaced the script: the new one goes on.
        [ "$(print_digest)" = "$digest" ] || exec sh "$0" "$@"
    done
}

# What the script and the parts it uses hold, as one number.
print_digest() {
    cat "$0" "$(dirname "$0")/lib/docker-memory.sh" "$(dirname "$0")/lib/service-report.sh" \
        "$(dirname "$0")/lib/found-sign-ins.sh" "$(dirname "$0")/lib/machine-network.sh" \
        "$(dirname "$0")/lib/network-address.sh" 2> /dev/null | cksum
}

main "$@"
