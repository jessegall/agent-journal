#!/bin/sh
# Exercises the real development updater on an isolated project with an additive and an incompatible migration.
#   try-development-release.sh <test project> <additive commit> <incompatible commit> <read-only MCP request file>
# The development stack must already be answering and contain the test's turn job.
set -eu

SOURCE=$(cd "$(dirname "$0")/../.." && pwd)
# Where the running probe and turn are noted, for the trap to end them.
TRIAL_STATE=$(mktemp -d "${TMPDIR:-/tmp}/journal-trial.XXXXXX")

main() {
    local request project updates
    request=$(cd "$(dirname "$4")" && pwd -P)/$(basename "$4")
    cd "$1"
    load_trial_libraries
    project=$(read_setting COMPOSE_PROJECT_NAME)
    case $project in ten4-*-test) ;; *) return 2 ;; esac
    [ -f "$request" ] || return 2
    [ -n "$(read_setting JOURNAL_RELEASES_FOLDER)" ] || return 2
    verify_trial_project "$project" || return 2
    updates=$PWD/storage/installation/reports
    [ ! -e "$updates/development-release" ] || return 2
    mkdir -p "$updates/development-work"
    cp "$request" "$updates/development-probe.json"
    trap 'end_trial_probe; release_trial_turn; rm -rf "$updates/development-probe-token" "$TRIAL_STATE"' EXIT
    docker compose exec -T -e JOURNAL_ISOLATED_TRIAL=yes app php \
        < "$SOURCE/tests/Fixtures/UpdateHandover/seed-probe.php"
    try_development_release "$updates" "$2" rolling
    try_development_release "$updates" "$3" held
}

# Uses the updater and its host-side libraries from the trial checkout.
load_trial_libraries() {
    local library
    for library in settings dumps rolling-release update-status development-release; do
        . "$SOURCE/scripts/lib/$library.sh"
    done
    . "$SOURCE/resources/terminal/lib/texts.sh"
}

# Requires the server and its data services to belong to the isolated project.
verify_trial_project() {
    local service id project
    for service in app web postgres redis turns; do
        id=$(docker compose ps --quiet "$service") || return 1
        case $id in ''|*[!0-9a-f]*) return 1 ;; esac
        project=$(docker inspect --format '{{index .Config.Labels "com.docker.compose.project"}}' "$id") || return 1
        [ "$project" = "$1" ] || return 1
    done
    [ "$(read_setting DB_HOST)" = postgres ] && [ "$(read_setting REDIS_HOST)" = redis ]
}

# Sends requests from before preparation until the new release has answered a page and a tool.
try_development_release() {
    local updates=$1 target=$2 mode=$3 old turns report expected status=0
    is_release_commit "$target" || return 2
    case $mode in
        rolling) expected=$(print_text update.rolling) ;;
        held) expected=$(print_text update.holding) ;;
        *) return 2 ;;
    esac
    old=$(docker compose exec -T app cat .installed-commit)
    turns=$(docker compose ps --quiet turns)
    start_trial_turn "$mode" || return 1
    : > "$updates/last.log"
    rm -f "$updates/development-probe-done"
    docker compose run -d --no-deps -T \
        -e JOURNAL_PROBE_TOKEN_FILE=/app/storage/installation/reports/development-probe-token \
        -e "JOURNAL_PROBE_MODE=$mode" -e JOURNAL_PROBE_DONE=/app/storage/installation/reports/development-probe-done \
        --volume "$SOURCE/tests/Hooks/probe-update.php:/probe-update.php:ro" updater \
        php /probe-update.php http://web:54700 600 /app/storage/installation/reports/development-probe.json > "$TRIAL_STATE/probe"
    printf '%s %s\n' "$old" "$target" > "$updates/development-release"
    mkdir -p "$updates/development-work"
    run_development_release "$updates" "$updates/development-work" "$updates/development-release" || status=$?
    touch "$updates/development-probe-done"
    cp "$updates/last.log" "$updates/development-update-$mode.log"
    report=$updates/development-probe-$mode.jsonl
    [ "$(docker wait "$(cat "$TRIAL_STATE/probe")")" -eq 0 ] || status=1
    docker logs "$(cat "$TRIAL_STATE/probe")" > "$report"
    end_trial_probe
    jq -s --arg mode "$mode" '
        {mode: $mode, pages: map(select(.kind=="page")) | length,
         tools: map(select(.kind=="tool")) | length,
         failed: map(select(.accepted | not)) | length,
         waitedMoreThanOneSecond: map(select(.kind=="page" and .elapsed_ms > 1000)) | length,
         slowestPageMs: (map(select(.kind=="page") | .elapsed_ms) | max)}
    ' "$report"
    jq -es 'any(.[]; .kind == "page") and any(.[]; .kind == "tool")' "$report" >/dev/null || status=1
    grep -Fqx "$expected" "$updates/development-update-$mode.log" || status=1
    [ "$status" -eq 0 ] && [ "$(docker compose exec -T app cat .installed-commit)" = "$target" ] || return 1
    finish_trial_turn "$mode" "$turns" "$updates"
}

# Starts one real queue turn and waits until its worker confirms it is active.
start_trial_turn() {
    printf '%s\n' "$1" > "$TRIAL_STATE/turn"
    docker compose exec -T redis redis-cli DEL "development-probe:$1:started" "development-probe:$1:release" \
        "development-probe:$1:finished" >/dev/null || return 1
    docker compose exec -T -e JOURNAL_ISOLATED_TRIAL=yes -e "JOURNAL_PROBE_TURN=$1" app php \
        < "$SOURCE/tests/Fixtures/UpdateHandover/seed-probe.php" || return 1
    wait_for_trial_turn "$1" started
}

# Confirms the same dispatcher remained through cutover and retires only once its turn has finished.
finish_trial_turn() {
    local old=$2 updates=$3 next left=30
    [ "$(docker compose ps --quiet turns)" = "$old" ] || return 1
    release_trial_turn
    wait_for_trial_turn "$1" finished || return 1
    while [ "$left" -gt 0 ] && ! docker exec "$old" test -f /tmp/journal-turns-drained; do
        left=$((left - 1))
        sleep 0.5
    done
    [ "$left" -gt 0 ] || return 1
    apply_development_turns "$PWD" "$updates" || return 1
    [ ! -f "$updates/development-turns" ] || return 1
    next=$(docker compose ps --quiet turns) || return 1
    [ -n "$next" ] && [ "$next" != "$old" ]
}

# Waits for the selected event from the trial job.
wait_for_trial_turn() {
    local event
    event=$(docker compose exec -T redis redis-cli --raw BLPOP "development-probe:$1:$2" 15) || return 1
    [ "${event##*'
'}" = "$2" ]
}

# Releases a test turn on success or if the trial exits early.
release_trial_turn() {
    [ -s "$TRIAL_STATE/turn" ] || return 0
    docker compose exec -T redis redis-cli RPUSH "development-probe:$(cat "$TRIAL_STATE/turn"):release" release >/dev/null
    rm -f "$TRIAL_STATE/turn"
}

# Removes only the test's own request sender.
end_trial_probe() {
    [ -s "$TRIAL_STATE/probe" ] || return 0
    docker rm -f "$(cat "$TRIAL_STATE/probe")" >/dev/null 2>&1 || :
    rm -f "$TRIAL_STATE/probe"
}

main "$@"
