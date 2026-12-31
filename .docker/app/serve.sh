#!/bin/sh
# Starts the web server of the journal.
set -eu

# As many workers for the pages all the time, which is also their limit in the Caddyfile: a page never waits for a start.
WORKERS=4

# A worker starts afresh after this many requests, so what it holds on to never grows without end. A start costs two
# seconds of a processor, and terminals ask hundreds of times a minute.
REQUESTS_LIMIT=5000

# The folder PHP and the connection service share the secrets they know each other by in.
CONNECTIONS_FOLDER=${JOURNAL_CONNECTIONS_FOLDER:-/run/connections}

main() {
    write_connection_secrets "$CONNECTIONS_FOLDER"
    keep_views_with_the_release
    note_the_start
    exec php artisan octane:frankenphp --host=0.0.0.0 --port=54706 --caddyfile=.docker/app/Caddyfile \
        "--workers=$WORKERS" "--max-requests=$REQUESTS_LIMIT"
}

keep_views_with_the_release() {
    [ -n "${JOURNAL_RELEASES_FOLDER:-}" ] || return 0
    VIEW_COMPILED_PATH=/app/bootstrap/cache/views
    export VIEW_COMPILED_PATH
    mkdir -p "$VIEW_COMPILED_PATH"
}

# A machine reports once after each start which of its processes still run.
note_the_start() {
    JOURNAL_STARTED_AT=$(date +%s)
    export JOURNAL_STARTED_AT
}

# Writes both secrets anew. A folder that is missing or read only, as in a cluster where they are a Secret, is left as
# it is, and the journal starts whatever happens here.
write_connection_secrets() {
    local folder=$1 name
    [ -d "$folder" ] && [ -w "$folder" ] || return 0
    for name in to-service to-journal; do
        write_secret "$folder" "$name" || printf 'No new secret for the connection service: %s\n' "$name" >&2
    done
}

# Puts the new secret in place in one step, so who reads it never finds half of one.
write_secret() {
    local folder=$1 name=$2 secret
    secret=$(od -An -tx1 -N32 /dev/urandom | tr -d ' \n') || return 1
    rm -f "$folder/.$name.new" &&
        printf '%s' "$secret" > "$folder/.$name.new" &&
        chmod 0444 "$folder/.$name.new" &&
        mv -f "$folder/.$name.new" "$folder/$name"
}

main "$@"
