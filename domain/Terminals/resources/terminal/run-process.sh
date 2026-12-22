#!/bin/sh
# Runs a process the journal started for a terminal chat's agent in the chat's folder, and reports its start, its output
# and its exit code with the process's own key, read from the input so no other program of the machine sees it.
#   run-process.sh <journal address> <chat folder> <process id> <command>
set -u

OUTPUT_BYTES_LIMIT=262144
BUNDLE=$(cd "$(dirname "$0")" && pwd)

main() {
    local origin folder process key log pid code
    origin=$1
    folder=$2
    process=$3
    read -r key
    log=$(log_file "$folder" "$process")
    # The journal sends a start again until it sees it arrived; one this terminal already has never runs twice.
    [ ! -e "$log" ] && [ ! -e "$log.runner" ] || return 0
    # The waiter tells the journal this process lives for as long as this runner does, until its end is reported.
    printf '%s\n' "$$" > "$log.runner"
    post_signal "$origin" "$process" "$key" "{\"signal\":\"started\",\"at\":$(now)}"
    if [ -f "$log.stop" ]; then
        : > "$log"
        post_end "$origin" "$process" "$key" "{\"signal\":\"stopped\",\"exitCode\":143,\"at\":$(now)}"
        rm -f -- "$log.stop" "$log.runner"
        return 0
    fi
    start_command "$folder" "$4" "$log" "$origin" "$process" "$key"
    pid=$!
    printf '%s\n' "$pid" > "$log.pid"
    # A stop that came while the command started finds it now.
    [ ! -f "$log.stop" ] || kill -TERM "$pid" 2> /dev/null
    post_output_while_running "$origin" "$process" "$key" "$pid" "$log"
    wait "$pid"
    code=$?
    post_output "$origin" "$process" "$key" "$log"
    post_end "$origin" "$process" "$key" "{\"signal\":\"stopped\",\"exitCode\":$code,\"at\":$(now)}"
    rm -f -- "$log.pid" "$log.end" "$log.origin" "$log.runner" "$log.stop"
}

log_file() {
    mkdir -p "$1/processes"
    printf '%s/processes/%s.log\n' "$1" "$2"
}

now() {
    date +%s
}

# The command runs in the chat's folder with nothing to read, beside this script, which waits for it. One with the token
# of a secret runs in the journal's own wrapper, which fills in the value and masks it.
start_command() {
    case "$2" in
        *'[[secret:'*)
            printf '%s\n' "$4" > "$3.origin"
            (cd "$1" && JOURNAL_TOKEN=$6 JOURNAL_ORIGIN_FILE="$3.origin" exec "$BUNDLE/bin/journal-command-executor" \
                --unreported "$5" sh -c "$2") > "$3" 2>&1 < /dev/null &
            ;;
        *) (cd "$1" && exec sh -c "$2") > "$3" 2>&1 < /dev/null & ;;
    esac
}

# What the command printed goes to the journal every two seconds, only when it grew since it last went.
post_output_while_running() {
    local sent size
    sent=-1
    while kill -0 "$4" 2> /dev/null; do
        size=$(wc -c < "$5" 2> /dev/null | tr -d ' ')
        if [ "${size:-0}" != "$sent" ]; then
            post_output "$1" "$2" "$3" "$5" && sent=${size:-0}
        fi
        sleep 2
    done
}

post_output() {
    tail -c "$OUTPUT_BYTES_LIMIT" "$4" > "$4.end" 2> /dev/null || return 0
    post_with_key "$1/shell-segments/$2/output" "$3" "@$4.end" 'text/plain'
}

post_signal() {
    post_with_key "$1/shell-segments/$2" "$3" "$4" 'application/json'
}

# The end is reported again until the journal takes it, for some ten minutes, as it may be away for an update. A refusal
# that will not pass, such as a process the journal does not know, is not tried again.
post_end() {
    local attempt status
    attempt=0
    while [ "$attempt" -lt 120 ]; do
        status=$(post_status "$1/shell-segments/$2" "$3" "$4")
        case "$status" in
            2??) return 0 ;;
            408 | 429) ;;
            4??) return 0 ;;
        esac
        attempt=$((attempt + 1))
        sleep 5
    done
}

# The status code of a report, or 000 when the journal was not reached; the key reaches curl on its standard input.
post_status() {
    printf 'header = "Authorization: Bearer %s"\n' "$2" | curl -q --config - --silent --max-time 10 \
        --connect-timeout 5 --max-redirs 0 --header 'Content-Type: application/json' --data-binary "$3" \
        --output /dev/null --write-out '%{http_code}' "$1" 2> /dev/null
}

# A report that fails never stops the process; the key reaches curl on its standard input.
post_with_key() {
    printf 'header = "Authorization: Bearer %s"\n' "$2" | curl -q --config - --silent --fail --max-time 10 \
        --connect-timeout 5 --max-redirs 0 --header "Content-Type: $4" --data-binary "$3" \
        --output /dev/null "$1" 2> /dev/null
}

main "$@"
