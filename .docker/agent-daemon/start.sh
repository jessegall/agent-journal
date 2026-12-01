#!/bin/sh
# Starts the view service that serves worktree writers' scoped Git views beside the Docker daemon, then the daemon.
# A daemon with no runner binary serves no views, so no writer is offered a worktree.   start.sh <dockerd arguments>
set -eu

main() {
    local runner="${JOURNAL_RUNNER:-/opt/journal-runner/journal-runner}"
    supervise_view_service "$runner"
    exec dockerd-entrypoint.sh "$@"
}

# The service shares the daemon's mounts and comes back after a crash; it refuses requests until the daemon runs.
supervise_view_service() {
    [ -x "$1" ] || return 0
    (
        while :; do
            "$1" view-service \
                --socket=/run/agent-docker/views.sock \
                --root=/srv/journal/views \
                --roots=/var/lib/docker/volumes,/srv/journal/workspaces \
                --group="${AGENT_DAEMON_SOCKET_GROUP:-0}" || true
            sleep 2
        done
    ) &
}

main "$@"
