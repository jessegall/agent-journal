#!/bin/sh
# Checks what the cleaner of the agents' Docker takes and keeps on a real, empty Docker of its own, with a Postgres and
# a Redis, all removed at the end: sh try-agents-docker-room.sh <folder of the journal's code>. Of this machine's own
# containers and images it touches only those it makes.
set -eu

run=journal-room-trial-$$
work=''
folder=''

main() {
    [ $# -eq 1 ] && [ -f "$1/.docker/app/Dockerfile" ] || fail 'Give the folder of the journal code.'
    folder=$(cd "$1" && pwd)
    work=$(mktemp -d "${TMPDIR:-/tmp}/room-trial.XXXXXX")
    trap finish_run EXIT
    trap 'exit 1' INT TERM
    build_journal
    start_services
    fill_docker

    printf '== first round, two hours on, with a ceiling of 100 MB\n'
    run_round 2 100
    check_gone 'images without a name' "$(count_nameless)" 0
    check_stays 'a fetched image that is not old yet' hello-world:latest
    check_stays 'the base of an image the journal built' alpine:3.21
    check_stays 'an image the journal built' journal-trial:1
    check_stays 'the image of a stopped container' busybox:1.37
    check_stays 'the image of a running container' redis:8-alpine
    check_cache

    printf '== second round, eight days on\n'
    run_round 192
    check_removed 'a fetched image nothing used' hello-world:latest
    check_stays 'the base of an image the journal built' alpine:3.21
    check_stays 'an image the journal built' journal-trial:1
    check_stays 'the image of a stopped container' busybox:1.37
    check_stays 'the image of a running container' redis:8-alpine

    printf '== third round: there is nothing left, so no line\n'
    run_round 193
    [ ! -e "$work/failed" ] || exit 1
    printf 'all held\n'
}

build_journal() {
    docker build --quiet --target development --tag "$run" --file "$folder/.docker/app/Dockerfile" "$folder"
}

start_services() {
    docker network create "$run" > /dev/null
    docker volume create "$run-socket" > /dev/null
    docker run --detach --name "$run-docker" --network "$run" --privileged --env DOCKER_TLS_CERTDIR= \
        --volume "$run-socket:/run/trial" docker:28-dind dockerd --host=unix:///run/trial/docker.sock > /dev/null
    docker run --detach --name "$run-postgres" --network "$run" --network-alias postgres \
        --env POSTGRES_HOST_AUTH_METHOD=trust --env POSTGRES_USER=journal --env POSTGRES_DB=journal \
        postgres:18-alpine -c max_locks_per_transaction=512 > /dev/null
    docker run --detach --name "$run-redis" --network "$run" --network-alias redis redis:8-alpine > /dev/null
    wait_for inside info
    wait_for docker exec "$run-postgres" pg_isready --quiet --host 127.0.0.1 --username journal
    write_environment
    in_journal php artisan migrate --force
}

write_environment() {
    printf 'APP_KEY=base64:%s\n' "$(head -c 32 /dev/urandom | base64)" > "$work/env"
    printf '%s\n' 'DB_CONNECTION=pgsql' >> "$work/env"
    printf '%s\n' 'DB_HOST=postgres' >> "$work/env"
    printf '%s\n' 'DB_DATABASE=journal' >> "$work/env"
    printf '%s\n' 'DB_USERNAME=journal' >> "$work/env"
    printf '%s\n' 'DB_PASSWORD=' >> "$work/env"
    printf '%s\n' 'CACHE_STORE=redis' >> "$work/env"
    printf '%s\n' 'REDIS_HOST=redis' >> "$work/env"
    printf '%s\n' 'QUEUE_CONNECTION=sync' >> "$work/env"
    printf '%s\n' 'LOG_STACK=null' >> "$work/env"
    printf '%s\n' 'JOURNAL_DOCKER_SOCKET=/run/trial/docker.sock' >> "$work/env"
}

in_journal() {
    docker run --rm --network "$run" --env-file "$work/env" --user root --volume "$run-socket:/run/trial" \
        --volume "$folder/tests/Docker:/app/tests/Docker:ro" "$run" "$@"
}

run_round() {
    in_journal php tests/Docker/try-agents-docker-room.php "$@"
}

inside() {
    docker exec --env DOCKER_HOST=unix:///run/trial/docker.sock "$run-docker" docker "$@"
}

build_inside() {
    local kit=$1 tag=$2
    docker exec --interactive --env DOCKER_HOST=unix:///run/trial/docker.sock --env DOCKER_BUILDKIT="$kit" \
        "$run-docker" docker build --tag "$tag" - > "$work/build.log" 2>&1
}

# Fetched images, one image of the journal, containers that stand, a build that failed and a cache over the ceiling.
fill_docker() {
    inside pull --quiet hello-world:latest > /dev/null
    inside pull --quiet busybox:1.37 > /dev/null
    inside pull --quiet redis:8-alpine > /dev/null
    inside pull --quiet alpine:3.21 > /dev/null
    inside create --name stopped busybox:1.37 true > /dev/null
    inside run --detach --name running redis:8-alpine > /dev/null
    printf 'FROM alpine:3.21\nRUN echo journal > /mark\n' | build_inside 0 journal-trial:1 \
        || fail 'The image of the journal did not build.'
    if printf 'FROM alpine:3.21\nRUN dd if=/dev/urandom of=/left bs=1M count=20\nRUN false\n' \
        | build_inside 0 journal-broken:1; then
        fail 'The build that has to fail did not.'
    fi
    printf 'FROM alpine:3.21\nRUN --mount=type=cache,target=/kept dd if=/dev/urandom of=/kept/big bs=1M count=300\n' \
        | build_inside 1 trial-cached:1 || fail 'The build with a cache mount did not build.'
    inside rmi trial-cached:1 > /dev/null
    # The containers of the failed build's steps are the other cleaner's work, which is not tried here.
    inside ps --all --quiet --filter status=exited > "$work/ended"
    local id
    while read -r id; do
        inside rm "$id" > /dev/null
    done < "$work/ended"
    printf 'before: %s images without a name, build cache %s\n' "$(count_nameless)" "$(cache_size)"
    [ "$(count_nameless)" -gt 0 ] || fail 'The failed build left no image without a name.'
}

count_nameless() {
    inside images --filter dangling=true --quiet | wc -l | tr -d ' '
}

cache_size() {
    inside system df --format '{{.Type}}={{.Size}}' | sed -n 's/^Build Cache=//p'
}

report() {
    local held=$1 label=$2
    if [ "$held" = yes ]; then
        printf 'yes  %s\n' "$label"
    else
        printf 'no   %s\n' "$label"
        : > "$work/failed"
    fi
}

check_stays() {
    local held=no
    ! inside image inspect "$2" > /dev/null 2>&1 || held=yes
    report "$held" "$1 stays: $2"
}

check_removed() {
    local held=yes
    ! inside image inspect "$2" > /dev/null 2>&1 || held=no
    report "$held" "$1 is gone: $2"
}

check_gone() {
    local held=no
    [ "$2" != "$3" ] || held=yes
    report "$held" "$1 left: $2"
}

check_cache() {
    local size held=no
    size=$(cache_size)
    case "$size" in
        *GB) ;;
        *MB) [ "${size%%[.M]*}" -gt 105 ] || held=yes ;;
        *) held=yes ;;
    esac
    report "$held" "the build cache is under its ceiling: $size"
}

wait_for() {
    local tries=0
    until "$@" > /dev/null 2>&1; do
        tries=$((tries + 1))
        [ "$tries" -lt 90 ] || fail "This did not answer: $*"
        sleep 1
    done
}

finish_run() {
    local status=$?
    trap - EXIT
    docker rm --force --volumes "$run-docker" "$run-postgres" "$run-redis" > /dev/null 2>&1 || true
    docker volume rm "$run-socket" > /dev/null 2>&1 || true
    docker network rm "$run" > /dev/null 2>&1 || true
    docker rmi "$run" > /dev/null 2>&1 || true
    rm -rf -- "$work"
    exit "$status"
}

fail() {
    echo "$1" >&2
    exit 1
}

main "$@"
