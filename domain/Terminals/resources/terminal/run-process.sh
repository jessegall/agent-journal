#!/bin/sh
# Runs a process the journal started for a terminal chat's agent in the chat's folder, and reports its start, its output
# and its exit code with the process's own key, read from the input so no other program of the machine sees it.
#   run-process.sh <journal address> <chat folder> <process id> <command>
set -u

OUTPUT_BYTES_LIMIT=262144

main() {
    local origin folder process key log pid code
    origin=$1
    folder=$2
    process=$3
    read -r key
    log=$(log_file "$folder" "$process")
    post_signal "$origin" "$process" "$key" "{\"signal\":\"started\",\"at\":$(now)}"
    start_command "$folder" "$4" "$log"
    pid=$!
    printf '%s\n' "$pid" > "$log.pid"
    post_output_while_running "$origin" "$process" "$key" "$pid" "$log"
    wait "$pid"
    code=$?
    post_output "$origin" "$process" "$key" "$log"
    post_signal "$origin" "$process" "$key" "{\"signal\":\"stopped\",\"exitCode\":$code,\"at\":$(now)}"
    rm -f -- "$log.pid" "$log.end"
}

log_file() {
    mkdir -p "$1/processes"
    printf '%s/processes/%s.log\n' "$1" "$2"
}

now() {
    date +%s
}

# The command runs in the chat's folder with nothing to read, beside this script, which waits for it.
start_command() {
    (cd "$1" && exec sh -c "$2") > "$3" 2>&1 < /dev/null &
}

post_output_while_running() {
    while kill -0 "$4" 2> /dev/null; do
        post_output "$1" "$2" "$3" "$5"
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

# A report that fails never stops the process; the key reaches curl on its standard input.
post_with_key() {
    printf 'header = "Authorization: Bearer %s"\n' "$2" | curl -q --config - --silent --max-time 10 \
        --connect-timeout 5 --max-redirs 0 --header "Content-Type: $4" --data-binary "$3" \
        --output /dev/null "$1" 2> /dev/null || true
}

main "$@"
