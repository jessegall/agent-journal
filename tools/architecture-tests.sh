#!/bin/sh
# Walks every architecture rule in six processes, then runs the architecture tests, printing every walker's progress.
#   sh tools/container-run.sh queue -- sh tools/architecture-tests.sh [phpunit arguments...]
set -u

main() {
    local progress=storage/framework/testing/architecture-walk.log times=storage/framework/testing/architecture-times.xml
    local walkers=6 follower status
    start_progress "$progress"
    follow_progress "$progress" &
    follower=$!
    walk_rules "$walkers" || stop_run "$follower"
    run_tests "$times" "$@"
    status=$?
    kill "$follower" 2>/dev/null
    print_slowest "$times"
    exit "$status"
}

# Each run starts with an empty progress file, so it shows only its own walkers.
start_progress() {
    mkdir -p "$(dirname "$1")"
    : > "$1"
}

follow_progress() {
    tail -n +1 -F "$1" 2>/dev/null
}

# The walkers share the batches through the fact cache's lock; the tests then find every fact cached.
walk_rules() {
    php tools/architecture-walk.php "$1"
}

run_tests() {
    local times=$1
    shift
    php artisan test --parallel --processes=6 --runner='Tests\Support\Parallel\CrashTolerantParallelRunner' \
        --log-junit="$times" "$@"
}

# A walk that failed leaves the facts incomplete, so no test runs on them.
stop_run() {
    kill "$1" 2>/dev/null
    echo "The architecture walk failed: no test runs."
    exit 1
}

# The ten slowest tests of the run, from the timing log.
print_slowest() {
    [ -f "$1" ] || return 0
    echo "Slowest tests:"
    php tools/architecture-test-times.php "$1" 10
}

main "$@"
