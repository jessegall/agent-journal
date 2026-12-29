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
. "$(dirname "$0")/lib/ports.sh"
. "$(dirname "$0")/lib/machine-network.sh"
. "$(dirname "$0")/lib/network-address.sh"
. "$(dirname "$0")/lib/settings.sh"
. "$(dirname "$0")/lib/script-digest.sh"
. "$(dirname "$0")/../resources/terminal/lib/texts.sh"
. "$(dirname "$0")/lib/update-status.sh"
. "$(dirname "$0")/lib/dumps.sh"
. "$(dirname "$0")/lib/rolling-release.sh"
. "$(dirname "$0")/lib/development-release.sh"
. "$(dirname "$0")/lib/cluster-journal.sh"
. "$(dirname "$0")/lib/github-key.sh"

# The rounds of ten seconds between two reports: often enough for the journal, which calls one of a minute ago old.
ROUNDS_PER_REPORT=3

main() {
    local round=0 scripts digest
    scripts=$(dirname "$0")
    digest=$(print_script_digest "$scripts")
    while :; do
        apply_development_release "$1" "$2"
        apply_development_turns "$1" "$2"
        apply_development_services "$1" "$2"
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

# Starts any new development services on the host after the checkout has installed the requested commit.
apply_development_services() {
    local request=$2/development-services pending=$2/development-services.pending checkout before after installed
    [ ! -f "$request" ] || mv -f "$request" "$pending" || return 0
    [ -f "$pending" ] || return 0
    if read -r before after < "$pending"; then
        checkout=$(read_setting JOURNAL_SOURCE_FOLDER "$1")
        checkout=$(cd "$1" && cd "${checkout:-.}" && pwd -P) || return 0
        installed=$(cat "$checkout/.installed-commit" 2>/dev/null) || installed=
        if [ "$after" = "$installed" ]; then
            (cd "$1" && start_added_services "$checkout" "$before") >> "$2/last.log" 2>&1 || :
            (cd "$1" && renew_built_services "$checkout") >> "$2/last.log" 2>&1 || :
        fi
    fi
    rm -f "$pending"
}

main "$@"
