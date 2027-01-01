#!/bin/sh
# Tries a project Docker's scratch folder in real Docker, beside a --restart always container and other agents'
# containers. Each check prints yes or no, and the code is 0 when all are yes. Needs the network.
#   sh tests/Projects/try-scratch.sh <commit or folder>
set -eu

PREFIX=trial-scratch-$$-
POSTGRES=postgres:18-alpine
REDIS=redis:8-alpine
ALPINE=alpine:3.21
STORAGE=01trialscratch000000000000
AGENT_A=01trialagenta0000000000000
AGENT_B=01trialagentb0000000000000
work=''
root=''

main() {
    [ $# -eq 1 ] || { printf 'Usage: sh tests/Projects/try-scratch.sh <commit or folder>\n' >&2; exit 2; }
    local here source
    here=$(CDPATH='' cd -- "$(dirname -- "$0")" && pwd)
    work=$(mktemp -d "${TMPDIR:-/tmp}/trial-scratch.XXXXXX")
    trap finish_run EXIT
    trap 'exit 1' INT TERM
    source=$(take_source "$1" "$here")
    docker build -f "$source/.docker/app/Dockerfile" --target app -t "${PREFIX}app" "$source"
    docker volume create "${PREFIX}root" > /dev/null
    root=$(docker volume inspect -f '{{.Mountpoint}}' "${PREFIX}root")
    start_journal "$source"
    make_agents
    : > "$work/failures"
    try_left_behind
    try_other_agents
    try_without_scratch
    report_failures
}

report_failures() {
    local failures
    failures=$(grep -c . "$work/failures" || :)
    printf '%s checks said no\n' "$failures"
    [ "$failures" -eq 0 ]
}

# Prints the folder with the files to try: a folder as it stands, or a commit of the repository the script stands in.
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

# The journal's app on a database of its own, with the machine's Docker as the agents' Docker. The folder of project
# Dockers is a volume at the path Docker keeps it, so the app and Docker see it at one path.
start_journal() {
    local source=$1 password key
    password=$(head -c 24 /dev/urandom | base64 | tr '+/' '-_')
    key="base64:$(head -c 32 /dev/urandom | base64)"
    docker network create "${PREFIX}net" > /dev/null
    docker run -d --name "${PREFIX}postgres" --network "${PREFIX}net" --network-alias postgres \
        -e POSTGRES_DB=journal -e POSTGRES_USER=journal -e "POSTGRES_PASSWORD=$password" "$POSTGRES" > /dev/null
    docker run -d --name "${PREFIX}redis" --network "${PREFIX}net" --network-alias redis "$REDIS" > /dev/null
    docker run --rm --network "${PREFIX}net" "$POSTGRES" \
        sh -c 'until pg_isready -q -h postgres -U journal -d journal; do sleep 1; done'
    docker run -d --name "${PREFIX}app" --network "${PREFIX}net" --user 0 --entrypoint sleep \
        -v /var/run/docker.sock:/var/run/docker.sock -v "${PREFIX}root:$root" \
        -e JOURNAL_DOCKER_SOCKET=/var/run/docker.sock -e "APP_KEY=$key" \
        -e DB_CONNECTION=pgsql -e SHELL_DB_CONNECTION=pgsql -e DB_HOST=postgres -e DB_DATABASE=journal \
        -e DB_USERNAME=journal -e "DB_PASSWORD=$password" -e REDIS_HOST=redis \
        -e BROADCAST_CONNECTION=null -e LOG_CHANNEL=stderr "${PREFIX}app" infinity > /dev/null
    docker exec "${PREFIX}app" php artisan migrate --force
    docker exec "${PREFIX}app" mkdir -p /tmp/trial
    docker cp "$source/tests/Projects/try-scratch-step.php" "${PREFIX}app:/tmp/trial/step.php"
}

# Runs one step of the journal's program on the folder's Docker: journal_step <step> [arguments]
journal_step() {
    local step=$1
    shift
    docker exec "${PREFIX}app" php /tmp/trial/step.php "$step" "$root" "$STORAGE" "$PREFIX" "$@"
}

# The container of an agent, as the journal makes it: its actor's label and the socket folder, read only.
start_agent() {
    local name=$1 actor=$2
    docker run -d --name "${PREFIX}$name" --label "journal.actor=$actor" \
        --mount "type=bind,source=$root/$STORAGE/$PREFIX/socket,target=/run/project-docker,readonly" \
        "$ALPINE" sleep infinity > /dev/null
}

make_agents() {
    docker volume create "${PREFIX}scratch-a" > /dev/null
    docker run --rm -v "${PREFIX}scratch-a:/s" "$ALPINE" \
        sh -c 'echo of-agent-a > /s/secret-of-a && chmod 644 /s/secret-of-a'
    docker exec "${PREFIX}app" mkdir -p "$root/$STORAGE/$PREFIX/socket"
    start_agent writer-a "$AGENT_A"
}

# Has the journal start the folder's Docker for agent A: start_docker [scratch volume]
start_docker() {
    local writer
    writer=$(docker inspect -f '{{.Id}}' "${PREFIX}writer-a")
    journal_step start "$writer" "$@"
    wait_for_inner
}

daemon_id() {
    docker ps -q --filter "name=journal-project-docker-$STORAGE" | head -n 1
}

inner() {
    docker exec "$(daemon_id)" docker -H unix:///project-api/docker.sock "$@"
}

wait_for_inner() {
    local latest
    latest=$(($(date +%s) + 120))
    until inner version > /dev/null 2>&1; do
        [ "$(date +%s)" -lt "$latest" ] || { docker logs --tail 40 "$(daemon_id)" >&2; exit 1; }
        sleep 1
    done
}

# Waits a while for the left-behind container to run again, and prints whether it reads agent A's file.
left_reads_secret() {
    local latest
    latest=$(($(date +%s) + 60))
    until [ -n "$(inner ps -q --filter name=left --filter status=running)" ]; do
        [ "$(date +%s)" -lt "$latest" ] || break
        sleep 1
    done
    inner ps -a --filter name=left --format 'left behind: {{.Status}}' >&2
    inner exec left cat /s/secret-of-a 2> /dev/null || printf 'nothing'
}

# check <what should be> <expected> <seen>
check() {
    local answer=yes
    [ "$2" = "$3" ] || { answer=no; printf '%s\n' "$1" >> "$work/failures"; }
    printf '%s: %s (seen: %s)\n' "$answer" "$1" "$3"
}

try_left_behind() {
    start_docker "${PREFIX}scratch-a"
    inner run -d --restart always --name left -v /projects/scratch:/s "$ALPINE" sleep infinity > /dev/null
    check 'agent A alone: a container it leaves behind reads its scratch folder' of-agent-a "$(left_reads_secret)"
    check 'agent A alone: nobody else holds the socket folder' no "$(journal_step reached "$AGENT_A")"
}

try_other_agents() {
    start_agent agent-b "$AGENT_B"
    check 'a running container of agent B is seen' yes "$(journal_step reached "$AGENT_A")"
    docker stop -t 1 "${PREFIX}agent-b" > /dev/null
    check 'a stopped container of agent B is seen' yes "$(journal_step reached "$AGENT_A")"
    printf 'Docker lists its folder as: '
    docker inspect -f '{{range .Mounts}}{{.Source}}{{end}}' "${PREFIX}agent-b"
    docker rm -f "${PREFIX}agent-b" > /dev/null
    check 'once it is removed, nobody else is seen' no "$(journal_step reached "$AGENT_A")"
}

try_without_scratch() {
    journal_step stop-scratch
    check 'the Docker that has a scratch folder is stopped' '' \
        "$(docker ps -a -q --filter "name=journal-project-docker-$STORAGE")"
    start_docker
    check 'without the scratch folder the left-behind container reads nothing of it' nothing "$(left_reads_secret)"
}

finish_run() {
    local status=$? name
    trap - EXIT
    [ -z "$root" ] || journal_step remove > /dev/null 2>&1 || :
    for name in writer-a agent-b app postgres redis; do
        docker rm -f -v "${PREFIX}$name" > /dev/null 2>&1 || :
    done
    docker volume rm "${PREFIX}scratch-a" "${PREFIX}root" > /dev/null 2>&1 || :
    docker network rm "${PREFIX}net" > /dev/null 2>&1 || :
    docker image rm "${PREFIX}app" > /dev/null 2>&1 || :
    rm -rf -- "$work"
    exit "$status"
}

main "$@"
