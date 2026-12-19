#!/bin/sh
# Starts the Redis that holds only the signals of agents' commands, in memory: agents may only add one, and only who
# reads the password in the folder shared with the listener may read and remove them.
set -eu

main() {
    local password
    password=$(od -An -tx1 -N24 /dev/urandom | tr -d ' \n')
    printf '%s' "$password" > "${JOURNAL_SIGNALS_FOLDER:-/run/journal-signals}/password"
    exec docker-entrypoint.sh redis-server --port 6379 --protected-mode no --save '' --appendonly no \
        --maxmemory 16mb --maxmemory-policy noeviction \
        --user default off \
        --user agent on nopass '~signals' -@all +xadd \
        --user journal on ">$password" '~signals' -@all +xread +xdel
}

main "$@"
