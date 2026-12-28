#!/bin/sh
# Prints how the agents of a role were started, for record-round.sh: the calls that did it, and of each agent where it
# ran, how long its start took and what it wrote.
#   record-starts.sh <container of the database> <role, as LIKE takes it> <from> <seconds>
set -eu

main() {
    docker exec -i "$1" psql --username journal --dbname journal --tuples-only --no-align --quiet \
        --set role="$2" --set begin="$3" --set seconds="$4" << 'SQL'
with played as (
    select a.actor_id, a.role, a.created_at,
        exists (select from driver_runs r where r.actor_id = a.actor_id and r.type = 'turn') as is_in_container,
        (select min(h.created_at) from driver_run_hook_calls h join driver_runs r on r.id = h.driver_run_id
            where r.actor_id = a.actor_id) as first_hook_at
    from agents a
    where a.role like :'role' and a.created_at >= :'begin'::timestamptz
        and a.created_at < :'begin'::timestamptz + make_interval(secs => :seconds)
), words as (
    select p.actor_id, json_agg(part order by m.created_at, m.number, place) as words
    from played p
    join messages m on m.actor_id = p.actor_id
    cross join lateral regexp_split_to_table(m.body, '\n\n+') with ordinality as parts (part, place)
    where part <> ''
    group by p.actor_id
), dispatches as (
    select r.actor_id, h.payload -> 'tool_input' as input,
        (extract(epoch from h.created_at - :'begin'::timestamptz) * 1000)::int as at
    from driver_run_hook_calls h
    join driver_runs r on r.id = h.driver_run_id
    where h.event = 'PreToolUse' and h.payload ->> 'tool_name' = 'mcp__journal__agents_dispatch_many'
        and h.created_at >= :'begin'::timestamptz - interval '10 seconds'
        and h.created_at < :'begin'::timestamptz + make_interval(secs => :seconds)
)
select json_build_object(
    -- The images the agents ran on, by the id Docker gave each.
    'images', (select json_agg(distinct r.driver_image ->> 'imageDigest') from driver_runs r
        join played p on p.actor_id = r.actor_id where r.driver_image is not null),
    'dispatches', (select json_agg(json_build_object('actor', actor_id, 'at', at, 'input', input) order by at) from dispatches),
    'agents', (select json_agg(json_build_object(
        'actor', p.actor_id, 'role', p.role, 'isInContainer', p.is_in_container, 'words', w.words,
        'startTook', (extract(epoch from p.first_hook_at - p.created_at) * 1000)::int
    ) order by p.created_at, p.role) from played p left join words w on w.actor_id = p.actor_id)
);
SQL
}

main "$@"
