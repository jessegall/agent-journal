#!/bin/sh
# Reads how much processor time the commands of an agent used, which shows whether a slow command still works.

# The processor seconds of each process of the journal and each running segment of the agent's own shell lines, with all
# they started, as <id>=<seconds>,<id>=<seconds>. Nothing where ps is missing.
#   processor_times <chat folder> <process id of the driver>
processor_times() {
    local file pid runners
    command -v ps > /dev/null 2>&1 || return 0
    runners=
    for file in "$1"/processes/*.log.pid; do
        [ -f "$file" ] || continue
        pid=$(cat "$file" 2> /dev/null)
        [ -z "$pid" ] || runners="$runners $pid=$(basename "$file" .log.pid)"
    done
    ps -xww -o pid=,ppid=,time=,args= -U "$(id -u)" 2> /dev/null |
        jq -Rnr --arg driver "$2" --arg runners "$runners" "$SUM_TIMES"
}

# Adds the time of every command to all above it, up to the driver, and prints the sum for the ones with an id.
# shellcheck disable=SC2016
SUM_TIMES='
    # A time is [days-][hours:]minutes:seconds.
    def seconds_of:
        (split("-") | if length == 2 then . else ["0"] + . end) as [$days, $clock]
        | reduce ($clock | split(":")[] | tonumber) as $part (0; . * 60 + $part)
        | . + ($days | tonumber) * 86400;
    def segment_of:
        capture("^\\S+ (?:\\S*/)?journal-command-executor (?:--[a-z]+ )?(?<id>[0-9A-Za-z]{26})(?: |$)").id? // null;

    [inputs | capture("^ *(?<pid>[0-9]+) +(?<parent>[0-9]+) +(?<time>[0-9:.-]+) +(?<line>.*)$")] as $all
    | (reduce $all[] as $one ({}; .[$one.pid] = $one.parent)) as $parents
    | def above($depth): ., ($parents[.] // empty | select($depth < 100) | above($depth + 1));
    (reduce $all[] as $one ({}; reduce ($one.pid | above(0)) as $pid (.; .[$pid] += ($one.time | seconds_of)))) as $sums
    | (reduce ($all[] | select(any(.pid | above(0); . == $driver)) | {pid, id: (.line | segment_of)} | select(.id))
        as $one ({}; .[$one.id] = ([.[$one.id] // 0, $sums[$one.pid]] | max))) as $segments
    | (reduce ($runners | split(" ")[] | select(. != "") | split("=")) as [$pid, $id]
        ($segments; if $sums[$pid] then .[$id] = $sums[$pid] else . end))
    | to_entries | select(. != []) | map("\(.key)=\(.value * 100 | round / 100)") | join(",")
'
