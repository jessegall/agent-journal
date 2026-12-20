#!/bin/sh
# Starts the Redis that holds only the signals of agents' commands, in memory: agents may only add one, and only who
# reads the password in the folder shared with the listener may read and remove them. An agent that fills it never keeps
# the signals of others out: a full Redis lets go of what it holds and takes the next one. No signal is larger than 1 MB.
set -eu

main() {
    local password
    password=$(od -An -tx1 -N24 /dev/urandom | tr -d ' \n')
    printf '%s' "$password" > "${JOURNAL_SIGNALS_FOLDER:-/run/journal-signals}/password"
    exec docker-entrypoint.sh redis-server --port 6379 --protected-mode no --save '' --appendonly no \
        --maxmemory 16mb --maxmemory-policy allkeys-lru --proto-max-bulk-len 1mb --client-query-buffer-limit 1mb \
        --user default off \
        --user agent on nopass '~signals' -@all +xadd \
        --user journal on ">$password" '~signals' -@all +xread +xdel
}

main "$@"
