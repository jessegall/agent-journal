#!/bin/sh
# Replays pages and MCP calls through the app switch on an isolated Docker project.
#   sh tests/Hooks/try-app-handover.sh <test PHP container> <test Compose project>
set -eu

main() {
    local probe result summary
    case $2 in ten*-handover-test) ;; *) return 2 ;; esac
    [ -z "$(docker ps -aq --filter "label=com.docker.compose.project=$2")" ] || return 2
    JOURNAL_PROBE_SOURCE=$(pwd)
    JOURNAL_PROBE_IMAGE=$(docker inspect --format '{{.Image}}' "$1")
    COMPOSE_PROJECT_NAME=$2
    COMPOSE_FILE=$JOURNAL_PROBE_SOURCE/tests/Fixtures/UpdateHandover/compose.yaml
    export JOURNAL_PROBE_SOURCE JOURNAL_PROBE_IMAGE COMPOSE_PROJECT_NAME COMPOSE_FILE
    . ./scripts/lib/rolling-release.sh
    trap 'docker compose down -v >/dev/null' EXIT

    docker compose up -d --wait --wait-timeout 30 web app-old || { docker compose logs web; return 1; }
    point_front_door app-old
    probe=$(docker compose run -d --no-deps probe http://web:54700 20 /source/tests/Fixtures/UpdateHandover/tool-call.json)
    docker compose up -d --wait --wait-timeout 30 --no-recreate app-new
    point_front_door app-new
    docker compose stop app-old
    result=$(docker wait "$probe")
    summary=$(docker logs "$probe" | jq -s '
        {requests: length, failures: map(select(.accepted | not)),
         pageMaxMs: (map(select(.kind == "page") | .elapsed_ms) | max),
         pageReleases: (map(select(.kind == "page") | .release) | unique),
         toolReleases: (map(select(.kind == "tool") | .release) | unique)}')
    printf '%s\n' "$summary"
    [ "$result" -eq 0 ] && printf '%s\n' "$summary" | jq -e \
        '.failures == [] and .pageReleases == ["new", "old"] and .toolReleases == ["new", "old"]' >/dev/null
}

main "$@"
