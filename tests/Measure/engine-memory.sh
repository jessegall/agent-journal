#!/bin/sh
# Counts the memory of the engine with 1 and with 40 dispatchers, at rest and busy, beside today's turns container at
# rest and with three turns. Run it from the checkout of a TRIAL journal: it writes rows in that journal's database.
#   sh tests/Measure/engine-memory.sh <folder of the trial journal>
set -eu

SETTLE_SECONDS=30
SAMPLES=12
SAMPLE_SECONDS=5
TURN_WAIT_SECONDS=600

compose() {
    (cd "$journal" && docker compose --profile engine "$@")
}

# Prints "<cgroup bytes> <PHP proportional kilobytes> <PHP processes>" of a container now.
read_memory() {
    docker exec -i "$1" sh < "$checkout/tests/Measure/container-memory.sh"
}

# Prints the average and the highest of the samples of a container under its name.
report() {
    local label=$1 container=$2 sample=0 cgroup=0 pss=0 top=0 processes=0 bytes kilobytes count
    sleep "$SETTLE_SECONDS"
    while [ "$sample" -lt "$SAMPLES" ]; do
        read -r bytes kilobytes count << READ
$(read_memory "$container")
READ
        cgroup=$((cgroup + bytes / 1048576))
        pss=$((pss + kilobytes / 1024))
        [ "$((kilobytes / 1024))" -le "$top" ] || top=$((kilobytes / 1024))
        [ "$count" -le "$processes" ] || processes=$count
        sample=$((sample + 1))
        sleep "$SAMPLE_SECONDS"
    done
    printf '%-28s PHP %5s MB (highest %5s)   container %5s MB   PHP processes %s\n' \
        "$label" "$((pss / SAMPLES))" "$top" "$((cgroup / SAMPLES))" "$processes"
}

# Runs the measuring program in a new container of the engine's service and prints its name.
start_program() {
    local name=$1 mode=$2 count=$3
    compose run -d --no-deps --name "$name" \
        -v "$checkout/tests/Measure/engine-memory.php:/app/measure/engine-memory.php:ro" \
        -v "$checkout/tests/Engine/Fixtures/Dispatching/Dispatchers:/app/measure/Dispatchers:ro" \
        engine php /app/measure/engine-memory.php "$mode" "$count" > /dev/null
}

reset_rows() {
    start_program "engine-memory-reset" reset 40
    docker wait engine-memory-reset > /dev/null
    docker rm engine-memory-reset > /dev/null
}

stop_programs() {
    docker rm -f engine-memory-engine engine-memory-receive engine-memory-reset > /dev/null 2>&1 || :
}

measure_engine() {
    local count=$1
    reset_rows
    start_program engine-memory-engine engine "$count"
    report "engine, $count, at rest" engine-memory-engine
    start_program engine-memory-receive receive "$count"
    report "engine, $count, busy" engine-memory-engine
    stop_programs
}

wait_for_three_turns() {
    local waited=0 bytes kilobytes count
    echo 'Now send a message to three agents of the trial journal, one each, with work that takes some minutes.'
    while :; do
        read -r bytes kilobytes count << READ
$(read_memory "$turns")
READ
        [ "$count" -lt 4 ] || return 0
        [ "$waited" -lt "$TURN_WAIT_SECONDS" ] || { echo 'Three turns never ran at once.' >&2; return 1; }
        waited=$((waited + 2))
        sleep 2
    done
}

main() {
    journal=$1
    checkout=$(cd "$(dirname "$0")/../.." && pwd)
    turns=$(compose ps -q turns)
    trap stop_programs EXIT
    stop_programs
    compose stop engine > /dev/null 2>&1 || :
    report 'turns today, at rest' "$turns"
    measure_engine 1
    measure_engine 40
    wait_for_three_turns
    report 'turns today, three turns' "$turns"
    compose start engine > /dev/null 2>&1 || :
}

main "$@"
