#!/bin/sh
# Stands at the socket of the project's Docker in an agent's container until that Docker runs: the first connection has
# the journal start it and waits. "open" opens the door, or leads to a Docker that runs; "connect" takes one connection
# on standard input and output. Both need JOURNAL_TOKEN.
set -u

JOURNAL_BUNDLE=${JOURNAL_BUNDLE:-/usr/local/share/journal}
DOOR=${JOURNAL_DOCKER_DOOR:-/run/journal-docker/docker.sock}
PROJECT_DOCKER=${PROJECT_DOCKER:-/run/project-docker/docker.sock}
# The seconds the Docker of a project may take to start.
START_SECONDS=${JOURNAL_DOCKER_START_SECONDS:-120}
# The seconds after a refusal in which the next connections get the same answer at once.
QUIET_SECONDS=${JOURNAL_DOCKER_QUIET_SECONDS:-60}
# The seconds one side of a connection may go on after the other is done, such as a container that prints on.
IDLE_SECONDS=3600

. "$JOURNAL_BUNDLE/lib/signed-request.sh"

main() {
    case "$1" in
        open) open_door ;;
        connect) connect ;;
    esac
}

# The door stays when the driver ends, as a process of the agent may go on and need the Docker then. It has a session of
# its own, so stopping a turn leaves it.
open_door() {
    if [ -z "${JOURNAL_DOCKER_REFUSAL:-}" ] && is_open; then
        lead_to_docker
        return
    fi
    close_door
    setsid socat -t "$IDLE_SECONDS" "UNIX-LISTEN:$DOOR,fork,unlink-early,unlink-close=0,mode=0600" "EXEC:$0 connect" \
        < /dev/null > /dev/null 2>&1 &
    echo "$!" > "$DOOR.pid"
}

connect() {
    local answer later
    if [ -n "${JOURNAL_DOCKER_REFUSAL:-}" ]; then
        case "$JOURNAL_DOCKER_REFUSAL" in
            off) later="Docker is off for this project. A user turns it on on the project's page." ;;
            profile) later="Your profile doesn't allow Docker. Start a subagent with the Builder profile, or ask your user." ;;
            *) return 1 ;;
        esac
        answer=$(HOME=/dev/null jq -nc --arg message "$later" '{message: $message}')
        refuse "$answer"
        return 0
    fi
    if ! is_open; then
        refused_lately && return 0
        answer=$(ask_journal)
        wait_until_open || {
            # The journal knows more now than when the start was asked for.
            later=$(ask_journal)
            remember "${later:-$answer}"
            refuse "${later:-$answer}"
            return 0
        }
    fi
    lead_to_docker
    exec socat -t "$IDLE_SECONDS" - "UNIX-CONNECT:$PROJECT_DOCKER"
}

remember() {
    printf '%s\n%s\n' "$(($(date +%s) + QUIET_SECONDS))" "$1" > "$DOOR.refused"
}

# Refuses at once with the answer of a refusal that is not long ago, and fails when there is none.
refused_lately() {
    local latest words
    { read -r latest && read -r words; } 2> /dev/null < "$DOOR.refused" || return 1
    [ "$(date +%s)" -lt "$latest" ] || return 1
    refuse "$words"
}

# Puts the socket of the Docker itself in the place of the door. The connections the door took go on.
lead_to_docker() {
    ln -sfn "$PROJECT_DOCKER" "$DOOR.new" && mv -fT "$DOOR.new" "$DOOR"
    close_door
}

close_door() {
    local pid
    pid=$(cat "$DOOR.pid" 2> /dev/null) || return 0
    rm -f "$DOOR.pid"
    kill "$pid" 2> /dev/null || :
}

is_open() {
    socat -u OPEN:/dev/null "UNIX-CONNECT:$PROJECT_DOCKER" 2> /dev/null
}

# Has the journal start the Docker, and prints the words for the client when it does not come.
ask_journal() {
    local origin
    origin=$(read_origin) || return 0
    send_signed "${JOURNAL_TOKEN:-}" --max-time 20 --connect-timeout 5 --data "container=$(uname -n)" \
        "$origin/projects/docker"
}

wait_until_open() {
    local latest
    latest=$(($(date +%s) + START_SECONDS))
    until is_open; do
        [ "$(date +%s)" -lt "$latest" ] || return 1
        sleep 0.5
    done
}

# Answers as Docker does when it refuses something, so every client shows the words: refuse <JSON with a message>
refuse() {
    local line
    while IFS= read -r line && [ "${#line}" -gt 1 ]; do :; done
    printf 'HTTP/1.1 503 Service Unavailable\r\nContent-Type: application/json\r\nContent-Length: %s\r\n' "${#1}"
    printf 'Connection: close\r\n\r\n%s' "$1"
}

main "$@"
