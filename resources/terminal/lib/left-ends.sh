# The ends of processes the journal did not get while they ran, kept in the folder of their chat. It uses
# signed-request.sh.

# The most the journal keeps of what a command printed, as in run-process.sh.
OUTPUT_BYTES_LIMIT=262144

# Reports the ends the journal did not take from their runner, which gave up, each after what the command printed.
#   report_left_ends <origin> <chat folder>
report_left_ends() {
    local file process runner
    for file in "$2"/processes/*.log.exit; do
        [ -f "$file" ] || continue
        process=$(basename "$file" .log.exit)
        runner=$(cat "${file%.exit}.runner" 2> /dev/null)
        [ -z "$runner" ] || ! kill -0 "$runner" 2> /dev/null || continue
        tail -c "$OUTPUT_BYTES_LIMIT" "${file%.exit}" > "${file%.exit}.end" 2> /dev/null
        post_left "$1/shell-segments/$process/output" "$file" "@${file%.exit}.end" 'text/plain' &&
            post_left "$1/shell-segments/$process" "$file" "$(sed -n 2p "$file")" 'application/json' &&
            rm -f -- "$file" "${file%.exit}.end"
    done
    return 0
}

# Sends a report with the key of the process from the file; 0 once the journal took it or refused it for good.
#   post_left <address> <file> <body> <type of the body>
post_left() {
    local status
    status=$(send_signed "$(sed -n 1p "$2")" --max-time 10 --connect-timeout 5 --header "Content-Type: $4" \
        --data-binary "$3" --output /dev/null --write-out '%{http_code}' "$1" 2> /dev/null)
    case "$status" in
        408 | 429) return 1 ;;
        2?? | 4??) return 0 ;;
    esac
    return 1
}
