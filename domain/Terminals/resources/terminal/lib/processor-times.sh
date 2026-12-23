#!/bin/sh
# Reads how much processor time the programs of an agent used, so the journal can tell a slow command from a stuck one.

# The processor seconds of each process of the journal and each running part of the agent's own shell lines, with all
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
    ps -xww -o pid=,ppid=,time=,args= -U "$(id -u)" 2> /dev/null | LC_ALL=C sum_times "$2" "$runners"
}

# Adds the time of every program to all above it, up to the driver, and prints the sum for the ones with an id.
sum_times() {
    awk -v driver="$1" -v runners="$2" '
        # A time is [days-][hours:]minutes:seconds.
        function seconds_of(text,    parts, count, i, days, total) {
            days = 0
            if (split(text, parts, "-") == 2) {
                days = parts[1]
                text = parts[2]
            }
            count = split(text, parts, ":")
            total = 0
            for (i = 1; i <= count; i++) total = total * 60 + parts[i]
            return days * 86400 + total
        }
        {
            parent[$1] = $2
            used[$1] = seconds_of($3)
            if ($5 !~ /(^|\/)journal-command-executor$/) next
            part = $6 ~ /^--/ ? $7 : $6
            if (length(part) == 26 && part !~ /[^0-9A-Za-z]/) id[$1] = part
        }
        END {
            for (program in used) {
                above = program
                for (depth = 0; depth < 100 && above in used; depth++) {
                    sum[above] += used[program]
                    if (above == driver) {
                        isOfDriver[program] = 1
                        break
                    }
                    above = parent[above]
                }
            }
            for (program in id) {
                if (program in isOfDriver && sum[program] >= times[id[program]] + 0) times[id[program]] = sum[program]
            }
            count = split(runners, list, " ")
            for (i = 1; i <= count; i++) {
                split(list[i], runner, "=")
                if (runner[1] in sum) times[runner[2]] = sum[runner[1]]
            }
            for (name in times) {
                printf "%s%s=%.2f", separator, name, times[name]
                separator = ","
            }
        }
    '
}
