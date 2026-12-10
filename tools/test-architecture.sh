#!/bin/sh
# Walks every architecture rule in six processes, then runs the architecture tests in six shards, showing every line.
#   sh tools/container-run.sh queue -- sh tools/test-architecture.sh [phpunit arguments...]
set -u

main() {
    local progress=storage/framework/architecture-progress.log processes=6 follower status
    start_progress "$progress"
    follow_progress "$progress" &
    follower=$!
    export ARCHITECTURE_FILTER
    ARCHITECTURE_FILTER=$(filter_of "$@")
    walk_rules "$processes" || stop_run "$follower"
    php tools/architecture-shards.php "$@"
    status=$?
    kill "$follower" 2>/dev/null
    exit "$status"
}

# Each run starts with an empty progress file, so it shows only its own walkers and tests.
start_progress() {
    mkdir -p "$(dirname "$1")"
    : > "$1"
}

# Every walker and every finished test writes its line here, so the run shows them as they come.
follow_progress() {
    tail -n +1 -F "$1" 2>/dev/null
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

walk_rules() {
    # The progress file already shows every walker live; a failing walker still reports when the walk ends.
    php tools/architecture-walk.php "$1" --quiet
}

# A walk that failed leaves the facts incomplete, so no test runs on them.
stop_run() {
    kill "$1" 2>/dev/null
    echo "The architecture walk failed: no test runs."
    exit 1
}

main "$@"
