# The secret this machine makes for itself once, which shows the journal that a program runs on the machine that keeps a
# chat's session. It lies beside the installed clients, readable by its user alone.
print_machine_mark() {
    local folder file
    folder="${XDG_DATA_HOME:-$HOME/.local/share}/journal"
    file="$folder/machine-mark"
    if [ ! -s "$file" ]; then
        (
            umask 077
            mkdir -p "$folder" && od -An -N16 -tx1 /dev/urandom | tr -d ' \n' > "$file.$$" || exit 1
            # A link fails when another program made the mark first, which then stays.
            ln "$file.$$" "$file" 2> /dev/null
            rm -f -- "$file.$$"
        ) || return 1
    fi
    cat "$file"
}

# What this machine calls itself, only in plain characters, as the name stands in a line of curl's own settings.
print_machine_name() {
    local name
    name=$(hostname 2> /dev/null | tr -cd 'A-Za-z0-9._-')
    printf '%s' "${name%.local}"
}

# The SHA-256 digest of what comes in, as 64 hexadecimal characters.
digest_of_input() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum | cut -c1-64
    else
        shasum -a 256 | cut -c1-64
    fi
}

# The line for curl's standard input that names this machine to the journal at the address. Each journal gets a mark of
# its own, made from the secret and the journal's host: print_machine_mark_line <address>
print_machine_mark_line() {
    local mark name host
    mark=$(print_machine_mark) || return 0
    host=${1#*://}
    mark=$(printf '%s %s' "$mark" "${host%%/*}" | digest_of_input | cut -c1-32)
    printf 'header = "Journal-Machine-Mark: %s"\n' "$mark"
    name=$(print_machine_name)
    [ -z "$name" ] || printf 'header = "Journal-Machine-Name: %s"\n' "$name"
}
