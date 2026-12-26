#!/bin/sh
# Measures how many agents the second journal takes at their ordinary pace, how many hooks a second it answers at most,
# and the memory and the processor of its app. Nothing else may run meanwhile.
#   sh tests/Hooks/measure-capacity.sh [seconds of a round]
set -eu

SECONDS_OF_ROUND=${1:-40}
APP=journal-hooks-app-1

main() {
    local agents
    echo "== warming up"
    docker exec "$APP" php tests/Hooks/play-agents.php 1 20 1 working > /dev/null
    for agents in 20 50 100 200; do
        measure "$agents" working
    done
    for agents in 8 16 32 64; do
        measure "$agents" rushing
    done
    echo "== done $(date '+%H:%M:%S')"
}

# measure <agents> <working or rushing>
measure() {
    local watcher
    echo "== $1 agents, $2, $(date '+%H:%M:%S')"
    print_use &
    watcher=$!
    docker exec "$APP" php tests/Hooks/play-agents.php "$1" "$SECONDS_OF_ROUND" 1 "$2"
    wait "$watcher"
}

# What the containers of the second journal use, halfway the round.
print_use() {
    sleep $((SECONDS_OF_ROUND * 2 / 3))
    docker stats --no-stream --format '-- {{.Name}}: processor {{.CPUPerc}}, memory {{.MemUsage}}' | grep ' journal-hooks-' |
        grep -E 'app|hooks-hooks|background|postgres|redis'
}

main "$@"
