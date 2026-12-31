#!/bin/sh
# Plays a recorded minute of real agents on a copy of this journal, and writes a report beside that of an earlier version:
#   play-minute.sh <checkout> <folder for the copy> <container of the database> <recording> <folder for reports> <name> [<earlier name>]
set -eu

# Each agent does all it did in its order, as fast as the journal answers; PACE=recorded keeps to the recorded moments. With
# COPIES=yes each agent gets a copy of the project. Keep recordings and reports, which hold messages, out of Git.

HERE=$(cd "$(dirname "$0")" && pwd)
NAME=${JOURNAL_NAME:-journal-hooks}
JOURNAL_TEXTS=${JOURNAL_TEXTS:-$HERE/../../resources/terminal/texts.tsv}
. "$HERE/../../scripts/lib/service-memory.sh"
. "$HERE/../../resources/terminal/lib/texts.sh"

main() {
    local copy=$2 reports=$5 name=$6 earlier=${7:-} before= recording
    recording=$(basename "$4" .json)
    sh "$HERE/start-journal.sh" "$1" "$copy" "$3"
    # An earlier version plays with the player of this one; start-journal.sh gave it what counts.
    cp "$HERE"/Minute*.php "$HERE/play-minute.php" "$HERE/prepare-starts.php" "$copy/tests/Hooks/"
    cp "$4" "$copy/storage/minute.json"
    cp "$HERE/judge-replay.php" "$HERE/count-waiter.sh" "$HERE/idle-journal.sh" "$copy/tests/Hooks/"
    cp "$HERE/replay-base.json" "$copy/storage/replay-base.json"
    [ -z "$earlier" ] || { cp "$reports/$earlier.json" "$copy/storage/before.json" && before=storage/before.json; }
    in_app composer dump-autoload --quiet --no-scripts
    # With STARTS=yes the journal starts the agents in containers itself, and what they did plays in there.
    [ "${STARTS:-no}" != yes ] || sh "$HERE/prepare-starts.sh" "$copy" "$NAME" "$4"
    read_trial_memory "$copy" > "$copy/storage/memory-idle.tsv"
    mkdir -p "$reports"
    echo "== playing the minute"
    if ! play_and_count "$copy"; then
        check_recorded_memory "$copy" "$reports/$name-memory.json" || :
        echo FAILED
        return 1
    fi
    # shellcheck disable=SC2086 # no earlier report is no argument
    run_player "$copy" report storage/played.json storage/readings storage/kept.json "$recording" $before |
        tee "$reports/$name.txt"
    cp "$copy/storage/kept.json" "$reports/$name.json"
    mkdir -p "$HERE/../../storage/logs"
    cp "$copy/storage/kept.json" "$HERE/../../storage/logs/replay-last.json"
    judge_play "$copy" "$reports/$name" "$recording" "$before"
}

# Ends the report with what asks more than the release before, and PASSED or FAILED: judge_play <copy> <report> <recording>
# [<report before>]
judge_play() {
    local copy=$1 report=$2 recording=$3 before=$4 memory= status=0
    check_recorded_memory "$copy" "$report-memory.json" || memory='--failed=a service went over its memory, or was not measured'
    # shellcheck disable=SC2086 # no earlier report is no argument
    run_judge "$copy" judge storage/replay-base.json "$recording" storage/kept.json $before \
        ${memory:+"$memory"} > "$copy/storage/verdict.txt" || status=$?
    cat "$copy/storage/verdict.txt"
    cat "$copy/storage/verdict.txt" >> "$report.txt"
    return "$status"
}

# Writes the memory evidence and fails the trial if a service exceeds its limit or could not be sampled.
check_recorded_memory() {
    local copy=$1 report=$2 service
    read_trial_memory "$copy" > "$copy/storage/memory-peak.tsv"
    report_service_memory "$HERE/../.." "$copy/storage/memory-idle.tsv" "$copy/storage/memory-peak.tsv" > "$report"
    print_service_memory_breaches "$report"
    jq -r '.missing[]' "$report" | while IFS= read -r service; do
        print_text update.service_memory_missing service "$service"
    done
    jq -e '(.overLimit == []) and (.missing == [])' "$report" >/dev/null
}

# Reads the containers of the same Compose project and service definitions used to start the trial.
read_trial_memory() {
    local copy=$1
    set -- --project-name "$NAME" --env-file "$copy/.env" --file "$HERE/compose.yaml" \
        --file "$copy/storage/service-limits.json"
    [ "${STARTS:-no}" != yes ] || set -- "$@" --file "$HERE/compose.agents.yaml"
    HOOKS_SOURCE=$copy read_service_memory "$copy" "$@"
}

# Plays, and counts meanwhile and afterwards what the journal did for it.
play_and_count() {
    local watch lister
    mkdir -p "$1/storage/readings"
    # The database names its queries only once it is told to, and starts with none.
    ask_database 'create extension if not exists pg_stat_statements' > /dev/null
    ask_database 'select pg_stat_statements_reset()' > /dev/null
    sh "$HERE/read-work.sh" "$NAME" "$1/storage/readings/before"
    watch_locks "$1/storage/locks" &
    watch=$!
    [ "${COPIES:-no}" != yes ] || write_copies "$1" &
    list_containers > "$1/storage/containers" 2> /dev/null &
    lister=$!
    if ! run_player "$1" "${PACE:-stream}" storage/minute.json > "$1/storage/played.json"; then
        kill "$watch" 2> /dev/null || :
        echo "== the player stopped:" && head -c 2000 "$1/storage/played.json"
        echo "== the last words of the web server" && docker logs --tail 25 "$NAME-app-1" 2>&1 | cut -c1-300
        return 1
    fi
    kill "$watch" 2> /dev/null || :
    rm -rf "$1-copies"
    while [ "$(ask_database 'select count(*) from hook_events where attempts < 3 /* of the play */')" != 0 ]; do sleep 1; done
    # A connection of the database that does nothing reports after ten seconds what it did.
    sleep 11
    sh "$HERE/read-work.sh" "$NAME" "$1/storage/readings/after"
    {
        echo "most connections waiting for a lock=$(sort -n "$1/storage/locks" | tail -1)"
        echo "commands done again=$(count_lines postgres 'could not serialize')"
        echo "workers killed=$(count_lines app 'unexpected termination')"
        echo "tool hooks PHP answered=$(count_lines hooks 'PHP answers')"
        # The waiting script stands beside an agent on the machine of a user, which a play has not.
        docker exec "$NAME-app-1" sh tests/Hooks/count-waiter.sh . "/tmp/count-waiter-$$" 2> /dev/null ||
            echo "waiters that could not be counted=1000"
        kill "$lister" 2> /dev/null || :
        [ "${STARTS:-no}" != yes ] || count_containers "$1/storage/containers"
    } > "$1/storage/readings/counts.ini"
}

# Each container, volume, network and program the journal makes for its agents, for as long as the trial lasts.
list_containers() {
    [ "${STARTS:-no}" = yes ] || return 0
    exec docker exec "$NAME-agent-docker-1" docker events --filter event=create --filter event=exec_create \
        --filter event=pull --format '{{.Type}} {{.Action}} {{.Actor.Attributes.image}}'
}

# What was made for the agents, by its image: count_containers <file of list_containers>. The command of a program is left
# out but for its name.
count_containers() {
    sed -e 's/ exec_create: \([^ ]*\).* \([^ ]*\)$/ program \1 in \2/' -e 's/^container create /containers made, /' \
        -e 's/^container program /programs started in containers, /' -e 's/^\([a-z]*\) create.*/\1s made/' \
        -e 's/sha256:[0-9a-f]*/an agent/' -e 's/:[^ ]*$//' "$1" |
        sort | uniq -c | sed 's/^ *\([0-9]*\) \(.*\)/\2=\1/'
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

watch_locks() {
    while :; do
        ask_database "select count(*) from pg_stat_activity where wait_event_type = 'Lock' /* of the play */" >> "$1"
        sleep 1
    done
}

# Holds the play against the release before, in a container of its own.
run_judge() {
    local copy=$1
    shift
    HOOKS_SOURCE=$copy docker compose --env-file "$copy/.env" --file "$HERE/compose.yaml" --profile playback \
        run --rm --no-deps -T player php -d display_errors=stderr tests/Hooks/judge-replay.php "$@"
}

# Runs the player outside the app's cgroup so the web server's memory sample holds only the app.
run_player() {
    local copy=$1
    shift
    HOOKS_SOURCE=$copy docker compose --env-file "$copy/.env" --file "$HERE/compose.yaml" --profile playback \
        run --rm --no-deps -T player php -d memory_limit=4G -d display_errors=stderr tests/Hooks/play-minute.php "$@"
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
