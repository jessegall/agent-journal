#!/bin/sh
# Prints a recording of what the agents of a role did, from the database and the front door's log; it only reads:
#   record-round.sh <database's container> <door's container> <role, as LIKE takes it> <from> <seconds> [<earlier log>]
# A round fills that log within half an hour, so keep its first part apart; a recording holds messages: never in Git.
set -eu

HERE=$(cd "$(dirname "$0")" && pwd)

main() {
    local database=$1 door=$2 role=$3 from=$4 seconds=$5 folder
    folder=$(mktemp -d "${TMPDIR:-/tmp}/recording.XXXXXX")
    # shellcheck disable=SC2064 # the folder of this run, which is known now
    trap "rm -rf '$folder'" EXIT
    list_hooks "$database" "$role" "$from" "$seconds" > "$folder/hooks.json"
    { [ -z "${6:-}" ] || cat "$6"; docker logs --since "$from" "$door" 2>&1; } | sort -u > "$folder/door.log"
    sh "$HERE/record-starts.sh" "$database" "$role" "$from" "$seconds" > "$folder/starts.json"
    docker run --rm -e JOURNAL_WITHOUT_DATABASE=yes -e APP_ENV=production -e CACHE_STORE=array \
        -e APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= -v "$HERE/../..:/app" -v "$folder:/recorded:ro" \
        -w /app --entrypoint php "${JOURNAL_IMAGE:-agent-journal-6-development}" -d memory_limit=4G -d display_errors=stderr \
        tests/Hooks/record-minute.php /recorded/hooks.json /recorded/door.log "$from" "$seconds" |
        jq --compact-output --slurpfile starts "$folder/starts.json" '. + {starts: $starts[0]}'
}

# Every hook of each agent in its order, with the milliseconds since the one before it.
list_hooks() {
    docker exec -i "$1" psql --username journal --dbname journal --tuples-only --no-align --quiet \
        --set role="$2" --set begin="$3" --set seconds="$4" << 'SQL'
with sent as (
    select r.actor_id, a.driver, h.event, h.payload, r.created_at as run_at, h.number,
        extract(epoch from h.created_at - :'begin'::timestamptz) * 1000 as at
    from driver_run_hook_calls h
    join driver_runs r on r.id = h.driver_run_id
    join agents a on a.actor_id = r.actor_id
    where a.role like :'role' and h.created_at >= :'begin'::timestamptz
        and h.created_at < :'begin'::timestamptz + make_interval(secs => :seconds)
), paced as (
    select *, greatest(0, at - coalesce(lag(at) over (partition by actor_id order by run_at, number), 0)) as pause from sent
)
select json_agg(agent) from (
    select json_build_object('actor', actor_id, 'driver', min(driver), 'hooks', json_agg(json_build_object(
        'at', at::int, 'pause', pause::int, 'event', event, 'payload', payload) order by run_at, number)) as agent
    from paced group by actor_id
) agents;
SQL
}

main "$@"
