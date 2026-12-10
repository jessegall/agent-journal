#!/bin/sh
# Shared by the project's shell scripts: finding a local port that nothing listens on.
#   . scripts/lib/ports.sh

# Whether something listens on the port: curl's exit code 7 is a refused connection, so nothing is there.
is_port_taken() {
    local status=0
    curl --silent --max-time 2 --output /dev/null "http://127.0.0.1:$1" || status=$?
    [ "$status" -ne 7 ]
}

# Prints the first free port from the given one up to a hundred further, or fails: first_free_port 54700
first_free_port() {
    local port=$1 last=$(($1 + 99))
    while is_port_taken "$port"; do
        [ "$port" -lt "$last" ] || return 1
        port=$((port + 1))
    done
    echo "$port"
}

# Whether the text is a port number from 1 to 65535.
is_port_number() {
    case "$1" in '' | *[!0-9]*) return 1 ;; esac
    [ "$1" -ge 1 ] && [ "$1" -le 65535 ]
}
