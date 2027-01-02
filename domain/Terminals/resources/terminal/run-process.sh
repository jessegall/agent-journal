#!/bin/sh
# Runs a process of a terminal chat's agent in its project folder, and reports its start, its output and its exit code
# with the key of the process, which it reads from the input so no other program sees it.
set -u

OUTPUT_BYTES_LIMIT=262144
MISSING_FOLDER_CODE=126
# The most seconds between two looks at the output while nothing is printed, and the fewest between two looks at the
# memory of a command whose work runs on another machine.
QUIET_SECONDS=10
ELSEWHERE_SECONDS=60
BUNDLE=$(cd "$(dirname "$0")" && pwd)
export JOURNAL_BUNDLE="$BUNDLE"

. "$BUNDLE/lib/texts.sh"
. "$BUNDLE/lib/end-programs.sh"
. "$BUNDLE/lib/container-programs.sh"
. "$BUNDLE/lib/command-times.sh"
. "$BUNDLE/lib/command-memory.sh"
. "$BUNDLE/lib/journal-programs.sh"
. "$BUNDLE/lib/signed-request.sh"

main() {
    local origin folder process root key log pid watcher code
    JOURNAL_TOKEN=${JOURNAL_TOKEN-}
    MEMORY_USER=${MEMORY_USER-}
    START_REPORT=
    SENT=0
    DUE=0
    IS_OWED=no
    LOOKER=''
    origin=$1
    folder=$2
    process=$3
    root=${5:-}
    KEEPS_PLACE=${7:-false}
    read -r key
    log=$(log_file "$folder" "$process")
    # A terminal that closes ends every program below it, also this one: the end of the command is still to be reported.
    trap '' HUP TERM
    JOURNAL_COMMANDS_FOLDER="$folder/commands"
    export JOURNAL_COMMANDS_FOLDER
    mkdir -p "$JOURNAL_COMMANDS_FOLDER"
    # The journal sends a start again until it sees it arrived; one this terminal already has never runs twice. Making
    # the folder is the claim: of two that try at once only one succeeds.
    [ ! -e "$log" ] && [ ! -e "$log.runner" ] && mkdir "$log.claim" 2> /dev/null || return 0
    # The waiter reports this process as running for as long as this runner lives, until its end is reported.
    printf '%s\n' "$$" > "$log.runner"
    START_REPORT=$(HOME=/dev/null jq -cn --argjson at "$(now)" '{signal: "started", at: $at}')
    post_start "$origin" "$process" "$key"
    if [ -f "$log.stop" ]; then
        : > "$log"
        post_end "$origin" "$process" "$key" "$log" 143
        rm -f -- "$log.end" "$log.stop" "$log.runner"
        return 0
    fi
    if ! is_real_folder "$root"; then
        print_text launcher.project_folder_missing > "$log"
        post_end "$origin" "$process" "$key" "$log" "$MISSING_FOLDER_CODE"
        rm -f -- "$log.end" "$log.runner"
        return 0
    fi
    start_command "$root" "$4" "$log" "$origin" "$process" "$key"
    pid=$!
    printf '%s\n' "$pid" > "$log.pid"
    # A stop that came while the command started finds it now.
    [ ! -f "$log.stop" ] || kill -TERM "$pid" 2> /dev/null
    # Beside this script, which itself waits for the command and so sees its end at once.
    watch_while_running "$origin" "$process" "$key" "$pid" "$log" "${6:-false}" > /dev/null 2>&1 < /dev/null &
    watcher=$!
    wait "$pid"
    code=$?
    kill "$watcher" 2> /dev/null
    wait "$watcher" 2> /dev/null
    [ ! -f "$log.started" ] || START_REPORT=
    end_group "$pid"
    end_until_gone "$JOURNAL_COMMANDS_FOLDER" "$process"
    rm -f -- "$JOURNAL_COMMANDS_FOLDER/$process"
    post_end "$origin" "$process" "$key" "$log" "$code"
    rm -f -- "$log.pid" "$log.end" "$log.origin" "$log.runner" "$log.stop" "$log.memory" "$log.memory.next" \
        "$log.memory.built" "$log.looked" "$log.started"
}

log_file() {
    mkdir -p "$1/processes"
    printf '%s/processes/%s.log\n' "$1" "$2"
}

# Whether the folder is still there under the path it had when the agent started, and is no link to another one.
is_real_folder() {
    [ -n "$1" ] && [ "$(cd -P -- "$1" 2> /dev/null && pwd -P)" = "$1" ]
}

now() {
    date +%s
}

# The command runs in the project folder with nothing to read, beside this script, which waits for it. It gets a process
# group of its own and the mark of the process, by which all it started is found. One with a token runs in the
# journal's own wrapper, which fills in its value and masks it.
start_command() {
    : > "$JOURNAL_COMMANDS_FOLDER/$5"
    # A Mac has no setsid; its shell makes the group itself.
    command -v setsid > /dev/null 2>&1 || set -m
    case "$2" in
        *'[['*:*']]'*)
            printf '%s\n' "$4" > "$3.origin"
            (
                trap - HUP TERM
                cd "$1" && JOURNAL_TOKEN=$6 JOURNAL_ORIGIN_FILE="$3.origin" \
                    run_in_group "$BUNDLE/bin/journal-command-executor" --unreported "$5" sh -c "$2"
            ) > "$3" 2>&1 < /dev/null &
            ;;
        *)
            (
                trap - HUP TERM
                add_programs
                export JOURNAL_SEGMENT="$5"
                cd "$1" && run_in_group sh -c "$2"
            ) > "$3" 2>&1 < /dev/null &
            ;;
    esac
    set +m
}

# Runs the command as the first of a new process group, behind the programs of the user. One that starts agents keeps the
# ordinary place, as they and each of their hooks inherit it: run_in_group <command...>
run_in_group() {
    [ "$KEEPS_PLACE" = true ] || set -- sh "$BUNDLE/give-way.sh" "$@"
    ! command -v setsid > /dev/null 2>&1 || exec setsid "$@"
    exec "$@"
}

# While the command runs, what it prints goes to the journal and the memory it holds is noted. It looks every two seconds
# while the command prints and less often the longer it is quiet. A file says that the journal took the start, as this
# runs beside the script that sends the end.
watch_while_running() {
    local pause=2 elapsed=0 is_open=no shortest=1 looks
    SENT=0 DUE=0 IS_OWED=no LOOKER=''
    trap - HUP TERM
    [ "$6" != true ] || shortest=$ELSEWHERE_SECONDS
    looks=$(print_looks_folder "$JOURNAL_COMMANDS_FOLDER")
    MEMORY_USER=$(id -u)
    start_memory_pace
    : > "$5.looked"
    while kill -0 "$4" 2> /dev/null; do
        look_at_memory "$2" "$4" "$5"
        sleep "$pause"
        elapsed=$((elapsed + pause))
        # The start just went, and a short command is over before its first look.
        kill -0 "$4" 2> /dev/null || break
        if [ -n "$START_REPORT" ]; then
            post_start "$1" "$2" "$3"
            [ -n "$START_REPORT" ] || : > "$5.started"
        fi
        # The file is there once the command started.
        if [ "$is_open" = no ] && [ -f "$5" ]; then
            exec 3< "$5"
            is_open=yes
        fi
        if [ "$is_open" = yes ] && has_grown; then
            pause=2
            post_grown_output "$1" "$2" "$3" "$5"
        else
            [ "$pause" -ge "$QUIET_SECONDS" ] || pause=$((pause + 2))
            [ "$IS_OWED" = no ] || post_grown_output "$1" "$2" "$3" "$5"
        fi
    done
}

# Whether something was printed since the last look, asked of the shell alone. What is new is read away, which takes a
# program only when there is something.
has_grown() {
    local line=''
    IFS= read -r line <&3 || [ -n "$line" ] || return 1
    cat <&3 > /dev/null
}

# Sends what is new of the output, and owes it when the journal did not take it: post_grown_output <address> <id> <key>
# <file>. The size sent and what is owed are those of the watch.
post_grown_output() {
    local size
    # A Mac prints the count behind spaces.
    size=$(($(wc -c < "$4")))
    [ "$size" != "$SENT" ] || return 0
    IS_OWED=yes
    if post_added_output "$1" "$2" "$3" "$4" "$SENT" "$size" || post_output "$1" "$2" "$3" "$4" "$size"; then
        SENT=$size
        IS_OWED=no
    fi
}

# Looks at the memory when its time has come, beside the output, as Docker may take long to say what runs in a
# container. The times are those of the watch: look_at_memory <process id> <first program> <file of the output>
look_at_memory() {
    local is_again=no
    if [ -n "$LOOKER" ]; then
        ! kill -0 "$LOOKER" 2> /dev/null || return 0
        if wait "$LOOKER"; then
            count_missed_look 0 "$looks"
            # Space steady looks from completion so delayed work cannot bunch up with the next look.
            if [ "$MEMORY_PAUSE" -ge "$STEADY_SECONDS" ]; then
                DUE=$((elapsed + MEMORY_PAUSE))
            fi
        else
            # Another command was making the list: this one reads it at the next round.
            is_again=yes
            count_missed_look 2 "$looks"
        fi
        LOOKER=
    fi
    if [ "$is_again" = no ]; then
        [ "$elapsed" -ge "$DUE" ] || return 0
        pace_memory "$3.memory" "$shortest"
        DUE=$((elapsed + MEMORY_PAUSE))
    fi
    record_memory "$JOURNAL_COMMANDS_FOLDER" "$1" "$2" "$3.memory" "$looks" "$3.looked" &
    LOOKER=$!
}

# The start goes again with each look at the output until the journal took it, as it may be away for an update.
post_start() {
    [ -n "$START_REPORT" ] || return 0
    ! is_taken "$(post_status "$1/shell-segments/$2" "$3" "$START_REPORT" 'application/json')" || START_REPORT=
}

# Sends what stands in the output between two places. It fails for the first output and for more than the journal keeps,
# and when the journal does not have what came before: post_added_output <address> <id> <key> <file> <from> <to>
post_added_output() {
    [ "$5" -gt 0 ] && [ "$6" -gt "$5" ] && [ $(($6 - $5)) -lt "$OUTPUT_BYTES_LIMIT" ] || return 1
    tail -c "+$(($5 + 1))" "$4" | head -c $(($6 - $5)) > "$4.end" 2> /dev/null || return 1
    is_added "$(post_status "$1/shell-segments/$2/output" "$3" "@$4.end" 'text/plain' "$4.memory" "$5")"
}

# Whether the journal put the new output behind what it has. It answers 409 when that is not what came before.
is_added() {
    case "$1" in 2??) return 0 ;; esac
    return 1
}

# Sends the end of the output as it was at a size: post_output <address> <id> <key> <file> <size>
post_output() {
    head -c "$5" "$4" 2> /dev/null | tail -c "$OUTPUT_BYTES_LIMIT" > "$4.end" 2> /dev/null || return 0
    is_taken "$(post_status "$1/shell-segments/$2/output" "$3" "@$4.end" 'text/plain' "$4.memory" '' "$5")"
}

# The end of the output goes before the report of the end, which closes it. Each goes again until the journal takes it,
# for some ten minutes. An end nobody took stays in the folder of the chat, where the waiter finds it later.
#   post_end <journal address> <process id> <key> <file of the output> <exit code>
post_end() {
    local report
    report=$(HOME=/dev/null jq -cn --argjson code "$5" --argjson at "$(now)" '{signal: "stopped", exitCode: $code, at: $at}')
    (umask 077 && printf '%s\n%s\n' "$3" "$report" > "$4.exit")
    tail -c "$OUTPUT_BYTES_LIMIT" "$4" > "$4.end" 2> /dev/null
    # A start that is still owed goes once the journal is back, which it is when it took the output.
    post_until_taken "$1/shell-segments/$2/output" "$3" "@$4.end" 'text/plain' "$4.memory" &&
        post_start "$1" "$2" "$3" &&
        post_until_taken "$1/shell-segments/$2" "$3" "$report" 'application/json' &&
        rm -f -- "$4.exit"
    return 0
}

post_until_taken() {
    local attempt=0
    while [ "$attempt" -lt 120 ]; do
        ! is_taken "$(post_status "$@")" || return 0
        attempt=$((attempt + 1))
        sleep 5
    done
    return 1
}

# Whether the journal took the report with this status. A refusal that will not pass, such as of a process the journal
# does not know, counts as taken: it is not tried again.
is_taken() {
    case "$1" in
        408 | 429) return 1 ;;
        2?? | 4??) return 0 ;;
    esac
    return 1
}

# The status code of a report, or 000 when the journal was not reached. The most memory the command held goes with it.
#   post_status <address> <key> <body> <type of the body> [<file of that memory>] [<where new output begins>] [<size>]
post_status() {
    local memory=''
    { read -r memory < "${5:-}"; } 2> /dev/null || :
    send_signed "$2" --max-time 10 --connect-timeout 5 --header "Content-Type: $4" --data-binary "$3" \
        --header "Journal-Memory: $memory" --header "Journal-Output-From: ${6:-}" \
        --header "Journal-Output-Size: ${7:-}" \
        --output /dev/null --write-out '%{http_code}' "$1" 2> /dev/null
}

main "$@"
