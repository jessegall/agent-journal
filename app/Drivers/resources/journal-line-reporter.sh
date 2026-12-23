#!/bin/sh
# Reports one shell line the journal rewrote: when each of its segments started and stopped, and with which code.
#   journal-line-reporter <folder of the notes> <process of the shell that runs the line>   (JOURNAL_TOKEN in the environment)
set -u

# A segment runs this many tenths of a second before it is reported as running.
LONG_TENTHS=20
# The tenths of a second between two looks: a line is new for a short while, and watched less often after that.
QUICK_LOOK=1
SLOW_LOOK=5
QUICK_TENTHS=30
# The exit code of a segment that was killed, as that of any command the journal stops.
KILLED_CODE=143
# How often a report is sent before it is given up, with twice the pause after each time.
SEND_TRIES=6

# Follows the notes the segments leave, as journal-command-executor writes them, until the shell and every segment ended.
# A line that ends soon is reported once, at its end; while it lasts, each segment that runs for a while is reported too.
main() {
    local folder="$1" runs='' tenths=0 look note notes killed is_over is_aside=no
    exec 6< "$folder/notes" || return 1
    while :; do
        # The shell and the processes are looked at before the notes, so nothing they noted last is missed.
        is_over=no
        kill -0 "$2" 2> /dev/null || is_over=yes
        killed=$(list_killed "$runs")
        notes=
        while read -r note <&6; do
            notes="$notes$note
"
        done
        [ -z "$notes$killed" ] || runs=$(update_runs "$runs" "$notes$killed" "$tenths")
        if [ "$is_over" = yes ] && ! has_running "$runs"; then
            [ "$is_aside" = no ] || break
            # A late segment, from the background, then makes a new folder and is reported by itself. One that just noted its
            # start in this folder is found by the next look.
            is_aside=yes
            if [ ! -d "$folder.over" ] && mv "$folder" "$folder.over" 2> /dev/null; then
                folder=$folder.over
            fi
            continue
        fi
        if has_long_run "$runs" "$((tenths - LONG_TENTHS))"; then
            # Beside the look at the line, so a slow journal never holds up the notes.
            send_report "$(print_report "$runs")" 6<&- &
            runs=$(mark_reported "$runs")
        fi
        look=$SLOW_LOOK
        [ "$tenths" -ge "$QUICK_TENTHS" ] || look=$QUICK_LOOK
        sleep "0.$look"
        tenths=$((tenths + look))
    done
    rm -rf "$folder"
    wait
    send_report "$(print_report "$runs")"
}

# Prints the runs with the new notes in them: first what ended, in the order of the ends, then what still runs. Two notes of
# one look are at least a millionth of a second apart. Each run is one line, with a - for what is not known yet:
#   run <segment> <process> <started at> <stopped at> <exit code> <tenth it started in> <yes once reported>
update_runs() {
    printf '%s\n' "$1" "$2" | jq -nrR --arg tenth "$3" '
        now as $now
        | reduce (inputs | split(" ")) as $line ({ended: [], running: [], moment: $now};
            .moment += 0.000001
            | (.moment | tostring) as $moment
            | if $line[0] == "run" and $line[4] != "-" then .ended += [$line]
            elif $line[0] == "run" then .running += [$line]
            elif $line[0] == "start" then .running += [["run", $line[1], $line[2], $moment, "-", "-", $tenth, "no"]]
            elif $line[0] == "stop" then
                .ended += [.running[] | select(.[2] == $line[2]) | .[4] = $moment | .[5] = $line[3]]
                | .running |= map(select(.[2] != $line[2]))
            else . end)
        | (.ended + .running)[] | join(" ")
    '
}

# Prints a stop for each run whose process is gone; it counts only when the segment noted none itself.
list_killed() {
    local segment process stopped _type _started _rest
    while read -r _type segment process _started stopped _rest; do
        [ "$stopped" = - ] || continue
        kill -0 "$process" 2> /dev/null || printf 'stop %s %s %s\n' "$segment" "$process" "$KILLED_CODE"
    done << RUNS
$1
RUNS
}

# Whether a segment still runs.
has_running() {
    case "$1" in *' - - '*) return 0 ;; esac
    return 1
}

# Whether a segment that still runs started in this tenth or before it, and was not reported yet.
#   has_long_run <runs> <tenth>
has_long_run() {
    local stopped tenth reported _type _segment _process _started _code
    while read -r _type _segment _process _started stopped _code tenth reported; do
        [ "$stopped $reported" != '- no' ] || [ "$tenth" -gt "$2" ] || return 0
    done << RUNS
$1
RUNS
    return 1
}

# Prints the runs, each as reported.
mark_reported() {
    printf '%s\n' "$1" | sed 's/ no$/ yes/'
}

# Prints what is known of the runs, as the journal reads it.
print_report() {
    printf '%s\n' "$1" | jq -cnR '{runs: [
        inputs | split(" ") | select(.[0] == "run")
        | {segment: .[1], startedAt: (.[3] | tonumber)}
            + if .[4] == "-" then {} else {stoppedAt: (.[4] | tonumber), exitCode: (.[5] | tonumber)} end
    ]}'
}

# Sends a report until the journal took it or will never take it. The journal keeps only what is new in it, so one sent
# twice does no harm. Both addresses come from files the image or launcher writes, never from the agent's environment.
send_report() {
    local address attempt=0 pause=1
    while :; do
        if read -r address < "${JOURNAL_SIGNALS_FILE:-/etc/journal/signals}"; then
            ! print_signal "$1" | socat - "TCP:$address,connect-timeout=2" || return 0
        elif read -r address < "${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}"; then
            case "$(post_report "$1" "$address/shell-segments/line")" in
                408 | 429) ;;
                2?? | 4??) return 0 ;;
            esac
        else
            return 0
        fi
        attempt=$((attempt + 1))
        [ "$attempt" -lt "$SEND_TRIES" ] || return 0
        sleep "$pause"
        pause=$((pause * 2))
    done
}

# Prints the report for the signals Redis, each word with its length, as one word may hold any character.
print_signal() {
    local word
    printf 'AUTH agent signals\r\n'
    set -- XADD signals MAXLEN '~' 10000 '*' token "${JOURNAL_TOKEN:-none}" report "$1"
    printf '*%s\r\n' "$#"
    for word; do
        printf '$%s\r\n%s\r\n' "${#word}" "$word"
    done
}

# Prints the status the journal replies with, or 000 when it was not reached. The bearer reaches curl on its standard input.
post_report() {
    printf 'header = "Authorization: Bearer %s"\n' "${JOURNAL_TOKEN:-}" | curl -q --config - --silent \
        --max-time 30 --connect-timeout 5 --max-redirs 0 --header 'Content-Type: application/json' \
        --data-raw "$1" --output /dev/null --write-out '%{http_code}' "$2"
}

main "$@"
