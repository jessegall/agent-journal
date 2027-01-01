#!/bin/sh
# Reports one shell line the journal rewrote: when each of its segments started and stopped, and with which code.
#   journal-line-reporter <folder of the notes> <process of the shell that runs the line>   (JOURNAL_TOKEN in the environment)
set -u

. "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/signed-request.sh"

# A segment runs this many seconds before it is reported as running.
LONG_SECONDS=2
# How often a line with nothing running is looked at shortly before the looks are a second apart.
SHORT_LOOKS=10
# The exit code of a segment that was killed, as that of any command the journal stops.
KILLED_CODE=143
# How often a report is sent before it is given up, with twice the pause after each time.
SEND_TRIES=6

# Follows the notes the segments leave, as journal-command-executor writes them, until the shell and every segment ended.
# A line that ends soon is reported once, at its end; while it lasts, each segment that runs for a while is reported too.
# It waits for news in a pipe: a segment writes there with each note, and so does what waits for a time or for a process.
main() {
    local folder="$1" shell="$2" runs='' round=0 due=-1 looks=0 killed is_over is_aside=no note notes
    local segment process stopped _type _started _rest
    HAS_PIPE=no
    HAS_TIMED_READ=no
    WATCHERS=''
    WATCHED=' '
    exec 6< "$folder/notes" || return 1
    open_news "$folder/wake"
    while :; do
        # The shell and the processes are looked at before the notes, so nothing they noted last is missed.
        is_over=no
        kill -0 "$shell" 2> /dev/null || is_over=yes
        # A stop for each run whose process is gone; it counts only when the segment noted none itself.
        killed=
        while read -r _type segment process _started stopped _rest; do
            [ "$stopped" != - ] || kill -0 "$process" 2> /dev/null || killed="${killed}stop $segment $process $KILLED_CODE
"
        done << RUNS
$runs
RUNS
        notes=
        while read -r note <&6; do
            notes="$notes$note
"
        done
        [ -z "$notes" ] || looks=0
        [ -z "$notes$killed" ] || runs=$(update_runs "$runs" "$notes$killed" "$round")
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
        if has_due_run "$runs" "$due"; then
            # Beside the look at the line, so a slow journal never holds up the notes.
            send_report "$(print_report "$runs")" 6<&- 7>&- &
            runs=$(mark_reported "$runs")
        fi
        # One timer for the segments that started since the last one.
        if has_run_of "$runs" "$round"; then
            tell_once_ended "due $round" sleep "$LONG_SECONDS"
            round=$((round + 1))
        fi
        if [ "$HAS_TIMED_READ" = yes ] && [ "$looks" -lt "$SHORT_LOOKS" ] && ! has_running "$runs"; then
            # Its shell ends right after its last segment as a rule, and sends no news of that here.
            looks=$((looks + 1))
            sleep 0.1
            continue
        fi
        [ "$HAS_TIMED_READ" = yes ] || watch_processes "$shell" "$runs" "$is_over"
        await_news
    done
    end_watchers
    rm -rf "$folder"
    wait
    send_report "$(print_report "$runs")"
}

# Opens the pipe for reading and writing at once, so no side waits for the other, and finds what this shell can do.
open_news() {
    HAS_PIPE=no HAS_TIMED_READ=no WATCHERS='' WATCHED=' '
    if mkfifo -m 600 "$1" 2> /dev/null; then
        exec 7<> "$1"
        HAS_PIPE=yes
    fi
    # dash has no time limit for a read; the sh of a Mac has.
    ! { echo | read -r -t 1 _; } 2> /dev/null || HAS_TIMED_READ=yes
}

# Waits for news, or for a second where the shell can, after which the processes are looked at again.
await_news() {
    local news=''
    if [ "$HAS_PIPE" = no ]; then
        sleep 1
    elif [ "$HAS_TIMED_READ" = yes ]; then
        read -r -t 1 news <&7 || :
    else
        read -r news <&7 || :
    fi
    case "$news" in
        'due '*) due=${news#due } ;;
        'gone '*) forget_watched "${news#gone }" ;;
    esac
}

# Takes a process out of those that are watched, so one that still runs is watched again.
forget_watched() {
    WATCHED="${WATCHED%" $1 "*} ${WATCHED#*" $1 "}"
}

# Has each process still running report when it ends: the shell of the line and each segment.
#   watch_processes <process of the shell> <runs> <yes once the shell is over>
watch_processes() {
    local process stopped _type _segment _started _rest
    [ "$3" = yes ] || watch_process "$1"
    while read -r _type _segment process _started stopped _rest; do
        [ "$stopped" != - ] || watch_process "$process"
    done << RUNS
$2
RUNS
}

watch_process() {
    case "$WATCHED" in *" $1 "*) return 0 ;; esac
    WATCHED="$WATCHED$1 "
    tell_once_ended "gone $1" tail -s 0.1 --pid="$1" -f /dev/null
}

# Runs the program beside this one and puts the news in the pipe once it ends, a second later when it failed.
#   tell_once_ended <news> <program> [arguments...]
tell_once_ended() {
    local news=$1 child
    shift
    [ "$HAS_PIPE" = yes ] || return 0
    (
        child=
        trap '[ -z "$child" ] || kill "$child" 2> /dev/null; exit 0' TERM
        "$@" 6<&- 7>&- > /dev/null 2>&1 &
        child=$!
        wait "$child" || {
            sleep 1 6<&- 7>&- &
            child=$!
            wait "$child"
        }
        printf '%s\n' "$news" >&7
    ) &
    WATCHERS="$WATCHERS $!"
}

# Ends what still waits, so nothing outlives the reporter.
end_watchers() {
    local watcher
    for watcher in $WATCHERS; do
        kill "$watcher" 2> /dev/null
    done
}

# Prints the runs with the new notes in them: first what ended, in the order of the ends, then what still runs. Two notes of
# one look are at least a millionth of a second apart. Each run is one line, with a - for what is not known yet:
#   run <segment> <process> <started at> <stopped at> <exit code> <round of its timer> <yes once reported>
update_runs() {
    printf '%s\n' "$1" "$2" | HOME=/dev/null jq -nrR --arg round "$3" '
        now as $now
        | reduce (inputs | split(" ")) as $line ({ended: [], running: [], moment: $now};
            .moment += 0.000001
            | (.moment | tostring) as $moment
            | if $line[0] == "run" and $line[4] != "-" then .ended += [$line]
            elif $line[0] == "run" then .running += [$line]
            elif $line[0] == "start" then .running += [["run", $line[1], $line[2], $moment, "-", "-", $round, "no"]]
            elif $line[0] == "stop" then
                .ended += [.running[] | select(.[2] == $line[2]) | .[4] = $moment | .[5] = $line[3]]
                | .running |= map(select(.[2] != $line[2]))
            else . end)
        | (.ended + .running)[] | join(" ")
    '
}

# Whether a segment still runs.
has_running() {
    case "$1" in *' - - '*) return 0 ;; esac
    return 1
}

# Whether a segment that still runs, and was not reported yet, has had its time.
#   has_due_run <runs> <newest timer that ended>
has_due_run() {
    local stopped round reported _type _segment _process _started _code
    while read -r _type _segment _process _started stopped _code round reported; do
        [ "$stopped $reported" != '- no' ] || [ "$round" -gt "$2" ] || return 0
    done << RUNS
$1
RUNS
    return 1
}

# Whether a segment that still runs waits for the timer of this round.
#   has_run_of <runs> <round>
has_run_of() {
    case "$1
" in *" - - $2 no
"*) return 0 ;; esac
    return 1
}

# Prints the runs, each as reported.
mark_reported() {
    printf '%s\n' "$1" | sed 's/ no$/ yes/'
}

# Prints what is known of the runs, as the journal reads it.
print_report() {
    printf '%s\n' "$1" | HOME=/dev/null jq -cnR '{runs: [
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

# Prints the status the journal replies with, or 000 when it was not reached.
post_report() {
    send_signed "${JOURNAL_TOKEN:-}" --max-time 30 --connect-timeout 5 --header 'Content-Type: application/json' \
        --data-raw "$1" --output /dev/null --write-out '%{http_code}' "$2"
}

main "$@"
