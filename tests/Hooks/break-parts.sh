#!/bin/sh
# Kills each part of the second journal while agents work, and counts whether a hook got lost, was recorded twice or never
# got its answer. Rust has to answer (the setting hooks.prepare_answers).
#   sh tests/Hooks/break-parts.sh <folder of the journal> [agents]
set -eu

HOOKS_SOURCE=$1
AGENTS=${2:-20}
COMPOSE="$(cd "$(dirname "$0")" && pwd)/compose.yaml"
export HOOKS_SOURCE

main() {
    local before
    before=$(count_recorded)
    run_compose run --detach --no-deps --name journal-hooks-player app \
        php tests/Hooks/play-agents.php "$AGENTS" 85 "$(date +%S)" talked-to > /dev/null
    until docker logs journal-hooks-player 2>&1 | grep -q . || is_player_gone; do sleep 1; done
    sleep 12
    break_part hooks 3
    break_worker
    sleep 4
    break_part background 4
    break_part app 2
    break_part postgres 2
    break_part redis 2
    break_part web 1
    docker wait journal-hooks-player > /dev/null
    docker logs journal-hooks-player 2>&1 | grep -v WARNING
    docker rm journal-hooks-player > /dev/null
    sleep 5
    echo "recorded: $(($(count_recorded) - before))"
    ask "select 'recorded twice: '||count(*) from (select 1 from driver_run_hook_calls where driver_call_id is not null
        group by driver_run_id, event, driver_call_id having count(*) > 1) twice"
    ask "select 'still waiting: '||count(*)||', set aside: '||count(*) filter (where attempts >= 3) from hook_events"
}

# Kills the service at once, and starts it again after some seconds: break_part <service> <seconds>
break_part() {
    echo "== $(date '+%H:%M:%S') $1 is killed, and starts again after $2 seconds"
    docker kill "journal-hooks-$1-1" > /dev/null
    sleep "$2"
    docker start "journal-hooks-$1-1" > /dev/null
    sleep 7
}

# Kills one of the workers that handle waiting hooks; the keeper starts another.
break_worker() {
    echo "== $(date '+%H:%M:%S') a worker is killed"
    docker exec journal-hooks-background-1 sh -c \
        'for file in /proc/[0-9]*/cmdline; do
            if tr "\0" " " < "$file" | grep -q "^php artisan journal:handle-hook-events"; then
                kill -9 "$(basename "$(dirname "$file")")"
                exit 0
            fi
        done'
}

is_player_gone() {
    [ "$(docker inspect --format '{{.State.Running}}' journal-hooks-player)" != true ]
}

count_recorded() {
    ask 'select count(*) from driver_run_hook_calls'
}

ask() {
    docker exec journal-hooks-postgres-1 psql -U journal -d journal -Atc "$1"
}

run_compose() {
    docker compose --file "$COMPOSE" --env-file "$HOOKS_SOURCE/.env" "$@"
}

main "$@"
