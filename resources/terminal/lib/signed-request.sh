# Requests to the journal that prove themselves with a key. JOURNAL_ORIGIN_FILE names the file with its address.

# Sends a request with the key and prints what curl prints: send_signed <key> <what curl takes...>
send_signed() {
    local key=$1
    shift
    print_key_line "$key" | ask_curl "$@"
}

# As send_signed, with more lines for curl on the standard input, such as headers that no list of programs may show.
send_signed_lines() {
    local key=$1
    shift
    { print_key_line "$key"; cat; } | ask_curl "$@"
}

print_key_line() {
    printf 'header = "Authorization: Bearer %s"\n' "$1"
}

# The key reaches curl on its standard input, so no list of programs shows it. -q skips every .curlrc, and no redirect is
# followed, which would take the key elsewhere. A journal at localhost listens on 127.0.0.1 alone. Trying the other
# address of localhost first goes wrong now and then: a connection may get the journal's port as its own, and then reaches
# itself.
ask_curl() {
    curl -q --config - --silent --max-redirs 0 --connect-to localhost::127.0.0.1: "$@"
}

# The journal's address comes from a file the image or launcher writes, never from the agent's environment.
read_origin() {
    local file=${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}
    [ -s "$file" ] || return 1
    head -n 1 "$file"
}

# Tells the journal which files changed, and fails unless it took that: report_file_changes <report file>
report_file_changes() {
    local origin
    origin=$(read_origin) || return 1
    send_signed "${JOURNAL_TOKEN:-}" --show-error --fail --max-time 30 --header 'Content-Type: application/json' \
        --data-binary "@$1" --output /dev/null "$origin/file-changes"
}
