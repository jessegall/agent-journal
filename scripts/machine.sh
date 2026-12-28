#!/bin/sh
# Does on this machine what a development journal can not do from inside Docker: divides the memory, and reports what the
# services do and which sign-ins programs keep. Runs as a service, on macOS a file in ~/Library/LaunchAgents; once runs a round:
#   sh scripts/machine.sh <folder of the journal> <updates folder> [once]
set -eu

. "$(dirname "$0")/lib/docker-memory.sh"
. "$(dirname "$0")/lib/docker-start.sh"
. "$(dirname "$0")/lib/docker-priority.sh"
. "$(dirname "$0")/lib/service-report.sh"
. "$(dirname "$0")/lib/found-sign-ins.sh"
. "$(dirname "$0")/lib/machine-network.sh"
. "$(dirname "$0")/lib/network-address.sh"
. "$(dirname "$0")/lib/settings.sh"
. "$(dirname "$0")/lib/script-digest.sh"

# The rounds of ten seconds between two reports: often enough for the journal, which calls one of a minute ago old.
ROUNDS_PER_REPORT=3

main() {
    local round=0 scripts digest
    scripts=$(dirname "$0")
    digest=$(print_script_digest "$scripts")
    while :; do
        divide_memory "$1" "$2"
        report_docker_priority "$2"
        if [ $((round % ROUNDS_PER_REPORT)) -eq 0 ]; then
            write_service_report "$1" "$2"
            write_found_sign_ins "$1" "$2" || :
            update_machine_network "$1" "$2" || :
            update_network_address "$1" "$2" || :
        fi
        [ "${3:-}" != once ] || return 0
        round=$((round + 1))
        sleep 10
        # An update replaced a script: the new ones go on.
        [ "$(print_script_digest "$scripts")" = "$digest" ] || exec sh "$0" "$@"
    done
}

main "$@"
