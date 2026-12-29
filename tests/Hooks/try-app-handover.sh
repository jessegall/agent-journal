#!/bin/sh
# Replays pages and MCP calls through the app switch on an isolated Docker project.
#   sh tests/Hooks/try-app-handover.sh <test PHP container> <test Compose project>
set -eu

TRIAL_CONTAINER=

main() {
    local result summary target
    case $2 in ten*-handover-test) ;; *) return 2 ;; esac
    [ -z "$(docker ps -aq --filter "label=com.docker.compose.project=$2")" ] || return 2
    JOURNAL_PROBE_SOURCE=$(pwd)
    JOURNAL_PROBE_IMAGE=$(docker inspect --format '{{.Image}}' "$1")
    COMPOSE_PROJECT_NAME=$2
    COMPOSE_FILE=$JOURNAL_PROBE_SOURCE/tests/Fixtures/UpdateHandover/compose.yaml
    export JOURNAL_PROBE_SOURCE JOURNAL_PROBE_IMAGE COMPOSE_PROJECT_NAME COMPOSE_FILE
    . ./scripts/lib/rolling-release.sh
    . ./scripts/lib/development-release.sh
    trap 'clean_handover_trial "$TRIAL_CONTAINER"' EXIT

    docker compose up -d --wait --wait-timeout 30 web app-old || { docker compose logs web; return 1; }
    if docker compose run --rm --no-deps public-probe --fail --max-time 2 http://web:54716/hooks/claude; then
        return 1
    fi
    point_front_door app-old
    TRIAL_CONTAINER=$(docker compose run -d --no-deps probe \
        http://web:54700 20 /source/tests/Fixtures/UpdateHandover/tool-call.json)
    docker compose up -d --wait --wait-timeout 30 --no-recreate app-new
    target=$JOURNAL_PROBE_SOURCE
    docker compose exec -T -e JOURNAL_APP_HOST=app-new web caddy adapt \
        --config - --adapter caddyfile --validate < "$target/.docker/web/Caddyfile" >/dev/null
    point_development_door app-new
    docker compose stop app-old
    point_development_door app
    result=$(docker wait "$TRIAL_CONTAINER")
    summary=$(docker logs "$TRIAL_CONTAINER" | jq -s '
        {requests: length, failures: map(select(.accepted | not)),
         pageMaxMs: (map(select(.kind == "page") | .elapsed_ms) | max),
         pageReleases: (map(select(.kind == "page") | .release) | unique),
         callbackReleases: (map(select(.kind == "callback") | .release) | unique),
         toolReleases: (map(select(.kind == "tool") | .release) | unique)}')
    printf '%s\n' "$summary"
    [ "$result" -eq 0 ] && printf '%s\n' "$summary" | jq -e \
        '.failures == [] and ([.pageReleases, .toolReleases, .callbackReleases] | all(. == ["new", "old"]))' >/dev/null
}

# Removes the one-off probe as well as the services and volumes created by this trial.
clean_handover_trial() {
    [ -z "$1" ] || docker rm -f "$1" >/dev/null 2>&1 || :
    docker compose down -v --remove-orphans >/dev/null
}

main "$@"
