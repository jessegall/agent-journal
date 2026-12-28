#!/bin/sh
# Plays a recorded minute of real agents on a copy of this journal, and writes a report beside that of an earlier version:
#   play-minute.sh <checkout> <folder for the copy> <container of the database> <recording> <folder for reports> <name> [<earlier name>]
set -eu

# Each agent does all it did in its order, as fast as the journal answers; PACE=recorded keeps to the recorded moments. With
# COPIES=yes each agent gets a copy of the project. Keep recordings and reports, which hold messages, out of Git.

HERE=$(cd "$(dirname "$0")" && pwd)
NAME=${JOURNAL_NAME:-journal-hooks}

main() {
    local copy=$2 reports=$5 name=$6 earlier=${7:-} before=
    sh "$HERE/start-journal.sh" "$1" "$copy" "$3"
    # An earlier version plays with the player of this one.
    cp "$HERE"/Minute*.php "$HERE/play-minute.php" "$copy/tests/Hooks/"
    cp "$4" "$copy/storage/minute.json"
    [ -z "$earlier" ] || { cp "$reports/$earlier.json" "$copy/storage/before.json" && before=storage/before.json; }
    in_app composer dump-autoload --quiet --no-scripts
    echo "== playing the minute"
    play_and_count "$copy"
    mkdir -p "$reports"
    # shellcheck disable=SC2086 # no earlier report is no argument
    run_player report storage/played.json storage/counts.ini storage/kept.json $before |
        tee "$reports/$name.txt"
    cp "$copy/storage/kept.json" "$reports/$name.json"
}

# Plays, and counts meanwhile and afterwards what the journal did for it.
play_and_count() {
    local transactions watch before
    transactions=$(ask_database 'select sum(xact_commit) from pg_stat_database')
    before=$(read_processor_use)
    watch_locks "$1/storage/locks" &
    watch=$!
    [ "${COPIES:-no}" != yes ] || write_copies "$1" &
    if ! run_player "${PACE:-stream}" storage/minute.json > "$1/storage/played.json"; then
        kill "$watch" 2> /dev/null || :
        echo "== the player stopped:" && head -c 2000 "$1/storage/played.json"
        return 1
    fi
    kill "$watch" 2> /dev/null || :
    rm -rf "$1-copies"
    while [ "$(ask_database 'select count(*) from hook_events where attempts < 3')" != 0 ]; do sleep 1; done
    {
        echo "transactions=$(($(ask_database 'select sum(xact_commit) from pg_stat_database') - transactions))"
        echo "most connections waiting for a lock=$(sort -n "$1/storage/locks" | tail -1)"
        echo "commands done again=$(count_lines postgres 'could not serialize')"
        echo "workers killed=$(count_lines app 'unexpected termination')"
        echo "tool hooks PHP answered=$(count_lines hooks 'PHP answers')"
        { echo "$before"; read_processor_use; } | jq -Rrs '
            split("\n") | map(select(. != "") | split(" ") | {name: .[0], used: (.[1] | tonumber)}) | group_by(.name)[]
            | "seconds of processor, \(.[0].name)=\(((.[1].used - .[0].used) / 1000000) | round)"'
    } > "$1/storage/counts.ini"
}

# Writes a copy of the project for each agent, some seconds before it begins, as its start waits for it.
write_copies() {
    local start number=0
    for start in $(jq -r '.agents[].start | select(. > 0) / 1000 | floor' "$1/storage/minute.json"); do
        number=$((number + 1))
        {
            sleep $((start > 4 ? start - 4 : 0))
            git -C "$1" worktree add --quiet --detach "$1-copies/$number" HEAD
        } &
    done
    wait
}

# The microseconds of processor each container used so far, one to a line.
read_processor_use() {
    local name
    for name in app background postgres queue redis reverb web; do
        echo "$name $(docker exec "$NAME-$name-1" sed -n 's/^usage_usec //p' /sys/fs/cgroup/cpu.stat)"
    done
}

watch_locks() {
    while :; do
        ask_database "select count(*) from pg_stat_activity where wait_event_type = 'Lock'" >> "$1"
        sleep 1
    done
}

# A whole recording holds many megabytes of hooks, and an error has to be seen.
run_player() {
    in_app php -d memory_limit=4G -d display_errors=stderr tests/Hooks/play-minute.php "$@"
}

in_app() {
    docker exec "$NAME-app-1" "$@"
}

ask_database() {
    docker exec "$NAME-postgres-1" psql --username journal --dbname journal --tuples-only --no-align --command "$1"
}

count_lines() {
    docker logs "$NAME-$1-1" 2>&1 | grep -c "$2" || :
}

main "$@"
