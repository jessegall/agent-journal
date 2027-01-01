#!/bin/sh
# Tries Play for somebody signed in, in real Docker: a journal behind its own web server and a headless Chromium, with a
# design that tries the ten trials of its security review. Each says yes or no, with a picture; the code is 0 only when
# none says no. All it makes is removed but the pictures: sh tests/Play/try-play.sh <commit or folder> [picture folder]
set -eu

PREFIX=trial-play-$$-
PLAYWRIGHT=${PLAYWRIGHT:-1.66.0}
work=''
source=''

main() {
    [ $# -ge 1 ] || { printf 'Usage: sh tests/Play/try-play.sh <commit or folder> [folder for pictures]\n' >&2; exit 2; }
    local here pictures
    here=$(CDPATH='' cd -- "$(dirname -- "$0")" && pwd)
    . "$here/../Support/lib/trial-journal.sh"
    pictures=${2:-${TMPDIR:-/tmp}/trial-play-pictures}
    mkdir -p "$pictures"
    pictures=$(CDPATH='' cd -- "$pictures" && pwd)
    work=$(mktemp -d "${TMPDIR:-/tmp}/trial-play.XXXXXX")
    trap finish_run EXIT
    trap 'exit 1' INT TERM
    source=$(take_source "$1" "$here")
    build_images
    start_journal
    seed_designs
    run_trials "$pictures"
}

build_images() {
    docker build -f "$source/.docker/app/Dockerfile" --target app -t "${PREFIX}app" "$source"
    docker build -f "$source/.docker/web/Dockerfile" -t "${PREFIX}web" "$source"
    mkdir -p "$work/browser"
    # A voice, for the trial of speech at Close.
    printf '%s\n' "FROM mcr.microsoft.com/playwright:v$PLAYWRIGHT-noble" \
        'RUN apt-get update && apt-get install -y --no-install-recommends speech-dispatcher speech-dispatcher-espeak-ng espeak-ng' \
        'WORKDIR /trial' "RUN npm install --no-save playwright@$PLAYWRIGHT" > "$work/browser/Dockerfile"
    docker build -t "${PREFIX}browser" "$work/browser"
}

start_journal() {
    random_words > "$work/database-password"
    printf 'base64:%s\n' "$(head -c 32 /dev/urandom | base64)" > "$work/app-key"
    docker network create "${PREFIX}net" > /dev/null
    start_data
    wait_for_database
    docker run -d --name "${PREFIX}app" --network "${PREFIX}net" --network-alias app \
        -e "APP_KEY=$(cat "$work/app-key")" -e APP_URL=http://localhost:54700 -e JOURNAL_PLAY_PORT=54710 \
        -e DB_CONNECTION=pgsql -e SHELL_DB_CONNECTION=pgsql -e DB_HOST=postgres -e DB_DATABASE=journal \
        -e DB_USERNAME=journal -e "DB_PASSWORD=$(cat "$work/database-password")" -e REDIS_HOST=redis \
        -e BROADCAST_CONNECTION=null -e LOG_CHANNEL=stderr "${PREFIX}app" > /dev/null
    docker exec "${PREFIX}app" php artisan migrate --force
    # The browser joins this container's network, so both names of one's own machine lead to its two doors.
    docker run -d --name "${PREFIX}web" --network "${PREFIX}net" --network-alias web -e JOURNAL_SITE=:54709 \
        "${PREFIX}web" > /dev/null
    docker exec "${PREFIX}app" sh -c 'until curl -fsS -o /dev/null http://127.0.0.1:54706/up; do sleep 1; done'
}

# Runs one program of the browser's image on the trial's folder.
in_browser() {
    docker run --rm --name "${PREFIX}browser" --network "container:${PREFIX}web" --memory 2g \
        -e NODE_PATH=/trial/node_modules -v "$source:/source:ro" -v "$work:/work" "$@"
}

seed_designs() {
    in_browser "${PREFIX}browser" node /source/tests/Play/designs.cjs http://localhost:54700 /work/designs.json
    docker exec "${PREFIX}app" mkdir -p /tmp/trial
    docker cp "$source/tests/Play/seed.php" "${PREFIX}app:/tmp/trial/seed.php"
    docker cp "$work/designs.json" "${PREFIX}app:/tmp/trial/designs.json"
    docker exec -e QUEUE_CONNECTION=sync -e LONG_QUEUE_DRIVER=sync -e FILES_QUEUE_DRIVER=sync \
        -e TURN_QUEUE_DRIVER=sync -e IMAGE_QUEUE_DRIVER=sync -e CHECK_QUEUE_DRIVER=sync -e COPY_QUEUE_DRIVER=sync \
        -e SIGNIN_QUEUE_DRIVER=sync -e DEMO_QUEUE_DRIVER=sync "${PREFIX}app" \
        php /tmp/trial/seed.php http://localhost:54700 http://127.0.0.1:54710 /tmp/trial > "$work/ids.json"
}

run_trials() {
    in_browser -v "$1:/pictures" "${PREFIX}browser" node /source/tests/Play/trials.cjs /work/ids.json /pictures
    printf 'Pictures: %s\n' "$1"
}

finish_run() {
    local status=$? name
    trap - EXIT
    for name in web app postgres redis wait browser; do
        case "$status:$name" in 0:*) ;; *:app | *:web) docker logs --tail 30 "${PREFIX}$name" 2>&1 || : ;; esac
        docker rm -f -v "${PREFIX}$name" > /dev/null 2>&1 || :
    done
    docker network rm "${PREFIX}net" > /dev/null 2>&1 || :
    docker image rm "${PREFIX}app" "${PREFIX}web" "${PREFIX}browser" > /dev/null 2>&1 || :
    rm -rf -- "$work"
    exit "$status"
}

main "$@"
