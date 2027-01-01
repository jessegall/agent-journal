#!/bin/sh
# Reads how much processor time the commands of an agent used, which shows whether a slow command still works. Reads
# command-times.sh and container-programs.sh of the terminal beside it.

# The processor seconds of each process of the journal and each running segment of the agent's shell lines, with all
# they started here and in containers, as <id>=<seconds>,<id>=<seconds>, without a command whose time cannot be known.
#   processor_times <chat folder> <process id of the driver>
processor_times() {
    local file pid runners entry id used times
    command -v ps > /dev/null 2>&1 || return 0
    runners=
    for file in "$1"/processes/*.log.pid; do
        [ -f "$file" ] || continue
        pid=''
        { read -r pid < "$file"; } 2> /dev/null || :
        file=${file##*/}
        [ -z "$pid" ] || runners="$runners $pid=${file%.log.pid}"
    done
    times=
    for entry in $(ps -xww -o pid=,ppid=,time=,args= -U "$(id -u)" 2> /dev/null |
        HOME=/dev/null jq -Rnr --arg driver "$2" --arg runners "$runners" --arg elsewhere "$WORKS_ELSEWHERE" "$SUM_TIMES"); do
        id=${entry%%=*}
        used=$(used_in_containers "$1/commands" "$id") || continue
        used=$((used + ${entry#*=}))
        times="$times,$id=$((used / 100)).$(printf '%02d' $((used % 100)))"
    done
    [ -z "$times" ] || printf '%s\n' "${times#,}"
}

# Adds the time of every command to all above it, up to the driver, and prints the sum for the ones with an id, in
# hundredths of a second. One that has work done elsewhere has no sum.
# shellcheck disable=SC2016
SUM_TIMES='
    # A time is [days-][hours:]minutes:seconds.
    def seconds_of:
        (split("-") | if length == 2 then . else ["0"] + . end) as [$days, $clock]
        | reduce ($clock | split(":")[] | tonumber) as $part (0; . * 60 + $part)
        | . + ($days | tonumber) * 86400;
    # The id of a command, or of a line with one id for all of it, such as a loop, whose shell has that in its own line.
    def segment_of:
        (capture("^\\S+ (?:\\S*/)?journal-command-executor (?:--[a-z]+ )?(?<id>[0-9A-Za-z]{26})(?: |$)").id? // null)
        // (select(test("^-?(?:\\S*/)?(?:ba|da|z)?sh (?:-[a-z]+ )*-[a-z]*c "))
            | capture("export JOURNAL_SEGMENT=(?<id>[0-9A-Za-z]{26});").id? // null)
        // null;
    def program_of: split(" ")[0] | sub("^.*/"; "");
    # A docker that only passes on what runs in a container the journal marked, whose time is read there.
    def passes_on: (program_of | startswith("docker")) and test("JOURNAL_SEGMENT|journal\\.segment=");
    def works_elsewhere: (passes_on | not) and (program_of as $name | $elsewhere | split(" ") | any(. == $name));

    [inputs | capture("^ *(?<pid>[0-9]+) +(?<parent>[0-9]+) +(?<time>[0-9:.-]+) +(?<line>.*)$")] as $all
    | (reduce $all[] as $one ({}; .[$one.pid] = $one.parent)) as $parents
    | def above($depth): ., ($parents[.] // empty | select($depth < 100) | above($depth + 1));
    (reduce ($all[] | select(.line | passes_on | not)) as $one
        ({}; reduce ($one.pid | above(0)) as $pid (.; .[$pid] += ($one.time | seconds_of)))) as $sums
    | (reduce ($all[] | select(.line | works_elsewhere) | .pid | above(0)) as $pid ({}; .[$pid] = true)) as $unknown
    | [
        ($all[] | select(any(.pid | above(0); . == $driver)) | {pid, id: (.line | segment_of)} | select(.id)),
        ($runners | split(" ")[] | select(. != "") | split("=") | {pid: .[0], id: .[1]} | select($parents[.pid]))
    ]
    | group_by(.id)[]
    | select(any(.[]; $unknown[.pid]) | not)
    | "\(.[0].id)=\(map($sums[.pid] // 0) | max * 100 | round)"
'
