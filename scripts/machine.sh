#!/bin/sh
# Does on this machine what a development journal can not from inside Docker: memory, reports of services and sign-ins.
# Runs as a service; once runs a round, and the second argument is not used:
#   sh scripts/machine.sh <folder of the journal> <reports folder> [once]
set -eu

. "$(dirname "$0")/lib/lock.sh"
. "$(dirname "$0")/lib/update-requests.sh"
. "$(dirname "$0")/lib/docker-memory.sh"
. "$(dirname "$0")/lib/docker-start.sh"
. "$(dirname "$0")/lib/docker-priority.sh"
. "$(dirname "$0")/lib/stopped-services.sh"
. "$(dirname "$0")/lib/service-report.sh"
. "$(dirname "$0")/lib/found-sign-ins.sh"
. "$(dirname "$0")/lib/ports.sh"
. "$(dirname "$0")/lib/docker-doors.sh"
. "$(dirname "$0")/lib/machine-network.sh"
. "$(dirname "$0")/lib/network-address.sh"
. "$(dirname "$0")/lib/settings.sh"
. "$(dirname "$0")/lib/random.sh"
. "$(dirname "$0")/lib/artifact-viewer.sh"
. "$(dirname "$0")/lib/demos.sh"
. "$(dirname "$0")/lib/script-digest.sh"
. "$(dirname "$0")/../resources/terminal/lib/texts.sh"
. "$(dirname "$0")/lib/update-status.sh"
. "$(dirname "$0")/lib/dumps.sh"
. "$(dirname "$0")/lib/rolling-release.sh"
. "$(dirname "$0")/lib/connected-services.sh"
. "$(dirname "$0")/lib/jq.sh"
. "$(dirname "$0")/lib/development-release.sh"
. "$(dirname "$0")/lib/build.sh"
. "$(dirname "$0")/lib/image-inputs.sh"
. "$(dirname "$0")/lib/ready-images.sh"
. "$(dirname "$0")/lib/program-sources.sh"
. "$(dirname "$0")/lib/cluster-journal.sh"
. "$(dirname "$0")/lib/github-key.sh"
. "$(dirname "$0")/lib/waiting-starts.sh"
. "$(dirname "$0")/../domain/Terminals/resources/terminal/lib/digest.sh"

# The rounds of ten seconds between two reports: often enough for the journal, which calls one of a minute ago old.
ROUNDS_PER_REPORT=3

# What the machine does that the journal asks for; an update is the development updater's.
MACHINE_REQUESTS="network-switch machine-network docker-memory-cancel docker-memory docker-restart agent-memory"

main() {
    local round=0 scripts digest reports=$1/storage/installation/reports
    scripts=$(dirname "$0")
    digest=$(print_script_digest "$scripts")
    while :; do
        if prepare_updater_folders "$1"; then
            run_machine_round "$1" "$reports" "$round"
        fi
        [ "${3:-}" != once ] || return 0
        round=$((round + 1))
        sleep 10
        # An update replaced a script: the new ones go on. The digest takes two programs, so it is looked at with each
        # report, and new scripts go on within half a minute.
        [ $((round % ROUNDS_PER_REPORT)) -ne 0 ] || [ "$(print_script_digest "$scripts")" = "$digest" ] ||
            exec sh "$0" "$@"
    done
}

# One round: run_machine_round <folder of the journal> <reports folder> <rounds so far>
run_machine_round() {
    take_requests "$1" "$2" $MACHINE_REQUESTS
    adopt_development_state "$1"
    apply_development_release "$1" "$2"
    apply_development_turns "$1" "$2"
    apply_development_services "$1" "$2"
    divide_memory "$1" "$2"
    report_docker_priority "$2"
    take_waiting_starts "$1" || :
    if [ $(($3 % ROUNDS_PER_REPORT)) -eq 0 ]; then
        write_service_report "$1" "$2"
        write_found_sign_ins "$1" "$2" || :
        update_machine_network "$1" "$2" || :
        update_network_address "$1" "$2" || :
    fi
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
