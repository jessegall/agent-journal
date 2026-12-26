#!/bin/sh
# Measures how long agents wait for their hooks in the second journal, in some ten minutes: 10 and 20 agents on a quiet
# machine, and 10 while every core is busy, each three times. Nothing else may run meanwhile.
#   sh tests/Hooks/measure-load.sh [seconds of a round]
set -eu

SECONDS_OF_ROUND=${1:-60}
APP=journal-hooks-app-1
BUSY=journal-hooks-busy

main() {
    local round
    trap 'docker rm --force --volumes "$BUSY" > /dev/null 2>&1 || :' EXIT
    echo "== warming up"
    play_agents 10 30 > /dev/null
    for round in 1 2 3; do
        measure "$round" 10 quiet
        measure "$round" 20 quiet
        measure "$round" 10 busy
    done
    echo "== done $(date '+%H:%M:%S')"
}

# measure <number of the round> <agents> <quiet or busy>
measure() {
    [ "$3" != busy ] || keep_cores_busy
    echo "== round $1, $2 agents, $3, $(date '+%H:%M:%S')"
    play_agents "$2" "$SECONDS_OF_ROUND"
    [ "$3" != busy ] || docker rm --force --volumes "$BUSY" > /dev/null
    print_others
}

play_agents() {
    docker exec "$APP" php tests/Hooks/play-agents.php "$1" "$2" 1
}

# One endless loop for each core, in a container with the ordinary weight of what agents run.
keep_cores_busy() {
    docker run --detach --name "$BUSY" redis:8-alpine sh -c \
        'n=$(nproc); while [ "$n" -gt 0 ]; do (while :; do :; done) & n=$((n - 1)); done; wait' > /dev/null
}

# The containers beside the second journal that used the processor, so a round with other work in it is seen.
print_others() {
    docker stats --no-stream --format '{{.CPUPerc}} {{.Name}}' | grep -v ' journal-hooks-' |
        sort -rn | head -n 2 | sed 's/^/-- beside: /'
}

main "$@"
