#!/bin/sh
# Measures how many waiting hooks a second the workers of the second journal handle. Nothing else may run meanwhile.
#   sh tests/Hooks/measure-events.sh <folder of the journal> [agents] [hooks of each]
set -eu

HOOKS_SOURCE=$1
AGENTS=${2:-100}
HOOKS=${3:-60}
APP=journal-hooks-app-1
COMPOSE="$(cd "$(dirname "$0")" && pwd)/compose.yaml"
export HOOKS_SOURCE

main() {
    local workers seed=1000
    # Only the workers that are counted may work.
    docker stop --time 10 journal-hooks-background-1 > /dev/null
    for workers in 1 2 4 6 8; do
        seed=$((seed + 1))
        measure "$workers" "$seed"
    done
    run_workers 0
    echo "== done $(date '+%H:%M:%S')"
}

# measure <workers> <seed>: the first hooks go to warming up, so only those between two looks count.
measure() {
    local before after started ended
    echo "== $1 workers, $(date '+%H:%M:%S')"
    run_workers 0
    docker exec "$APP" php tests/Hooks/add-events.php "$AGENTS" "$HOOKS" "$2"
    run_workers "$1"
    wait_below $((AGENTS * HOOKS * 9 / 10))
    before=$(count_waiting)
    started=$(now)
    docker stats --no-stream --format '-- {{.Name}}: processor {{.CPUPerc}}, memory {{.MemUsage}}' |
        grep -E 'journal-hooks-(events|postgres|redis)' || :
    wait_below $((AGENTS * HOOKS / 5))
    after=$(count_waiting)
    ended=$(now)
    echo "handled $(((before - after) * 1000 / (ended - started))) hooks a second"
    wait_below 1
}

# run_workers <how many>
run_workers() {
    docker compose --file "$COMPOSE" --env-file "$HOOKS_SOURCE/.env" --profile events up --detach --no-deps \
        --scale events="$1" events 2> /dev/null
}

wait_below() {
    while [ "$(count_waiting)" -ge "$1" ]; do sleep 1; done
}

count_waiting() {
    docker exec journal-hooks-postgres-1 psql -U journal -d journal -Atc 'select count(*) from hook_events'
}

# The time in milliseconds, by the clock of the database.
now() {
    docker exec journal-hooks-postgres-1 psql -U journal -d journal -Atc 'select (extract(epoch from now()) * 1000)::bigint'
}

main "$@"
