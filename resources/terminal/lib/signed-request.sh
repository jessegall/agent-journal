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
    { print_key_line "$key"; pass_lines; } | ask_curl "$@"
}

# Passes its input on line by line, by the shell alone.
pass_lines() {
    local line
    while IFS= read -r line; do
        printf '%s\n' "$line"
    done
}

print_key_line() {
    printf 'header = "Authorization: Bearer %s"\n' "$1"
}

# The key reaches curl on standard input and stays out of the process list.
# Ignore .curlrc and leave redirects off. The Journal's localhost listener uses IPv4.
ask_curl() {
    if [ -n "${JOURNAL_TLS_PIN:-}" ]; then
        set -- --noproxy '*' --proto '=https' --insecure --pinnedpubkey "$JOURNAL_TLS_PIN" "$@"
    fi
    curl -q --config - --silent --max-redirs 0 --connect-to localhost::127.0.0.1: "$@"
}

# The journal's address comes from a file the image or launcher writes, never from the agent's environment.
read_origin() {
    local file=${JOURNAL_ORIGIN_FILE:-/etc/journal/origin} origin=
    [ -s "$file" ] || return 1
    read -r origin < "$file" || [ -n "$origin" ] || return 1
    printf '%s\n' "$origin"
}
