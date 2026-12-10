#!/bin/sh
# Runs the architecture tests in one process, which walks each file once for every rule it reads.
#   sh tools/container-run.sh queue -- sh tools/test-architecture.sh [phpunit arguments...]
set -u

main() {
    export ARCHITECTURE_FILTER
    ARCHITECTURE_FILTER=$(filter_of "$@")
    php vendor/bin/phpunit --testdox "$@" tests/Architecture/ArchitectureTest.php
}

# The run's --filter, so the walk covers only the rules the run reads; empty for a whole run.
filter_of() {
    local argument
    for argument in "$@"; do
        case "$argument" in
            --filter=*) printf '%s' "${argument#--filter=}" ;;
        esac
    done
}

main "$@"
