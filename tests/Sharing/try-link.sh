#!/bin/sh
# Tries the public link of an artifact and of a document in real Docker: the journal's web server, viewer and database, and a headless
# browser. Each step prints yes or no; the code is 0 only when all are yes. Everything it makes is removed at the end.
#   sh tests/Sharing/try-link.sh <commit or folder> [folder for pictures]
set -eu

PREFIX=trial-link-$$-
POSTGRES=postgres:18-alpine
REDIS=redis:8-alpine
CADDY=caddy:2.11.9-alpine
PLAYWRIGHT=1.57.0
work=''
source=''

main() {
    [ $# -ge 1 ] || { printf 'Usage: sh tests/Sharing/try-link.sh <commit or folder> [folder for pictures]\n' >&2; exit 2; }
    local here
    here=$(CDPATH='' cd -- "$(dirname -- "$0")" && pwd)
    work=$(mktemp -d "${TMPDIR:-/tmp}/trial-link.XXXXXX")
    trap finish_run EXIT
    trap 'exit 1' INT TERM
    source=$(take_source "$1" "$here")
    build_images "$here"
    start_journal "$here"
    walk_link
}

# Prints the folder with the files to try: a folder as it stands, or a commit of the repository this script stands in.
take_source() {
    local from=$1 here=$2
    if [ -d "$from" ]; then
        (CDPATH='' cd -- "$from" && pwd)
        return
    fi
    mkdir -p "$work/source"
    git -C "$here" archive --format=tar "$from" > "$work/source.tar"
    tar -xf "$work/source.tar" -C "$work/source"
    printf '%s\n' "$work/source"
}

build_images() {
    local here=$1
    docker build -q -f "$source/.docker/app/Dockerfile" --target console -t "${PREFIX}app" "$source"
    docker build -q -f "$source/.docker/hooks/Dockerfile" --target artifact-viewer -t "${PREFIX}viewer" "$source"
    docker build -q -f "$source/.docker/web/Dockerfile" -t "${PREFIX}web" "$source"
    mkdir -p "$work/browser"
    printf 'FROM mcr.microsoft.com/playwright:v%s-noble\nWORKDIR /trial\nRUN npm install --no-save playwright@%s\n' \
        "$PLAYWRIGHT" "$PLAYWRIGHT" > "$work/browser/Dockerfile"
    docker build -q -t "${PREFIX}browser" "$work/browser"
}

start_journal() {
    local here=$1
    cp "$here/link.php" "$here/walk.mjs" "$work/"
    random_words > "$work/database-password"
    random_words > "$work/viewer-password"
    printf 'https://journal.example {\n\ttls internal\n\treverse_proxy web:54707\n}\n' > "$work/TlsCaddyfile"
    chmod -R a+rX "$work"
    docker network create "${PREFIX}net" > /dev/null
    docker volume create "${PREFIX}releases" > /dev/null
    docker volume create "${PREFIX}artifacts" > /dev/null
    docker volume create "${PREFIX}copies" > /dev/null
    docker volume create "${PREFIX}socket" > /dev/null
    start_data
    wait_for_database
    in_app php artisan migrate --force
    printf "ALTER ROLE artifact_viewer LOGIN PASSWORD '%s';\n" "$(cat "$work/viewer-password")" \
        | docker exec -i "${PREFIX}postgres" psql -q -v ON_ERROR_STOP=1 -U journal -d journal > /dev/null
    start_doors
}

start_data() {
    docker run -d --name "${PREFIX}postgres" --network "${PREFIX}net" --network-alias postgres \
        -e POSTGRES_DB=journal -e POSTGRES_USER=journal -e "POSTGRES_PASSWORD=$(cat "$work/database-password")" \
        "$POSTGRES" > /dev/null
    docker run -d --name "${PREFIX}redis" --network "${PREFIX}net" --network-alias redis "$REDIS" > /dev/null
}

wait_for_database() {
    docker run --rm --name "${PREFIX}wait" --network "${PREFIX}net" "$POSTGRES" \
        sh -c 'until pg_isready -q -h postgres -U journal -d journal; do sleep 1; done'
}

# Runs one command of the journal, with the settings the test suite gives it and the trial's own database.
in_app() {
    local key queue
    key="base64:$(head -c 32 /dev/urandom | base64)"
    set -- "$@"
    docker run --rm --name "${PREFIX}console" --network "${PREFIX}net" -w /app \
        -e "APP_KEY=$(cat "$work/app-key" 2> /dev/null || printf '%s' "$key" | tee "$work/app-key")" \
        -e DB_CONNECTION=pgsql -e SHELL_DB_CONNECTION=pgsql -e DB_HOST=postgres -e DB_DATABASE=journal \
        -e DB_USERNAME=journal -e "DB_PASSWORD=$(cat "$work/database-password")" -e REDIS_HOST=redis \
        -e JOURNAL_SLOW_QUERY_MILLISECONDS=0 -e BROADCAST_CONNECTION=null -e CACHE_STORE=array \
        -e SESSION_DRIVER=array -e QUEUE_CONNECTION=sync \
        -e TURN_QUEUE_DRIVER=sync -e IMAGE_QUEUE_DRIVER=sync -e CHECK_QUEUE_DRIVER=sync \
        -e COPY_QUEUE_DRIVER=sync -e SIGNIN_QUEUE_DRIVER=sync -e LONG_QUEUE_DRIVER=sync -e FILES_QUEUE_DRIVER=sync -e DEMO_QUEUE_DRIVER=sync \
        -v "${PREFIX}releases:/srv/journal/artifact-releases" -v "${PREFIX}artifacts:/srv/journal/artifacts" \
        -v "${PREFIX}copies:/srv/journal/shared-copies" \
        -v "$work/link.php:/trial/link.php:ro" \
        "${PREFIX}app" "$@"
}

start_doors() {
    docker run -d --name "${PREFIX}viewer" --network "${PREFIX}net" --read-only --cap-drop ALL \
        -e VIEWER_DATABASE_HOST=postgres -e VIEWER_DATABASE=journal -e VIEWER_PASSWORD_FILE=/run/password \
        -e VIEWER_RELEASES=/srv/journal/artifact-releases -e VIEWER_COUNTERS=/data \
        -e VIEWER_SHARED_COPIES=/srv/journal/shared-copies -v "${PREFIX}copies:/srv/journal/shared-copies:ro" \
        -e VIEWER_SOCKET=/run/artifact-viewer/viewer.sock -e VIEWER_BUILD=trial \
        -v "$work/viewer-password:/run/password:ro" -v "${PREFIX}releases:/srv/journal/artifact-releases:ro" \
        -v "${PREFIX}socket:/run/artifact-viewer" -v /data "${PREFIX}viewer" > /dev/null
    # The address the journal serves itself has no value of its own: compose.yaml gives it this unused port.
    docker run -d --name "${PREFIX}web" --network "${PREFIX}net" --network-alias web -e JOURNAL_SITE=:54709 \
        -v "${PREFIX}socket:/run/artifact-viewer:ro" "${PREFIX}web" > /dev/null
    docker run -d --name "${PREFIX}tls" --network "${PREFIX}net" --network-alias journal.example \
        -v "$work/TlsCaddyfile:/etc/caddy/Caddyfile:ro" "$CADDY" > /dev/null
}

walk() {
    docker run --rm --name "${PREFIX}browser" --network "${PREFIX}net" -v "$work/walk.mjs:/trial/walk.mjs:ro" \
        "${PREFIX}browser" node /trial/walk.mjs "$@" || printf '%s\n' "$1" >> "$work/failed"
}

walk_link() {
    local first second third password
    first=$(random_words)
    second=$(random_words)
    third=$(random_words)
    password=$(random_words | cut -c1-12)
    in_app php /trial/link.php issue "$first"
    walk open "$first"
    in_app php /trial/link.php issue "$second" "$password"
    walk gone "$first"
    walk locked "$second" "$password"
    in_app php /trial/link.php revoke
    walk gone "$second"
    walk_document "$password"
    in_app php /trial/link.php issue "$third" "$password"
    # Last, as every wrong link is told to wait for the rest of that minute.
    walk limited "$third" "$password"
}

walk_document() {
    local password=$1 link
    link=$(random_words)
    in_app php /trial/link.php document-issue "$link" "$password"
    walk locked "$link" "$password"
    in_app php /trial/link.php document-update
    walk updated "$link" "$password"
    in_app php /trial/link.php document-end
    walk gone "$link"
}

# 32 random bytes in 43 characters, as a link's secret has them: the viewer takes no other last character.
random_words() {
    head -c 32 /dev/urandom | base64 | tr '+/' '-_' | tr -d '=\n'
}

finish_run() {
    local status=$? name
    trap - EXIT
    [ ! -e "$work/failed" ] || status=1
    for name in viewer web tls postgres redis wait console browser; do
        case "$status:$name" in 0:*) ;; *:viewer | *:web) docker logs --tail 20 "${PREFIX}$name" 2>&1 || : ;; esac
        docker rm -f -v "${PREFIX}$name" > /dev/null 2>&1 || :
    done
    docker volume rm "${PREFIX}releases" "${PREFIX}artifacts" "${PREFIX}copies" "${PREFIX}socket" > /dev/null 2>&1 || :
    docker network rm "${PREFIX}net" > /dev/null 2>&1 || :
    docker image rm "${PREFIX}app" "${PREFIX}viewer" "${PREFIX}web" "${PREFIX}browser" > /dev/null 2>&1 || :
    rm -rf -- "$work"
    exit "$status"
}

main "$@"
