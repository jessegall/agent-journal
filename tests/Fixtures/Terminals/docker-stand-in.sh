#!/bin/sh
# Stands in for docker on a machine: notes each call in DOCKER_LOG, runs the command of a run in the folder it mounts, and
# ends that command on a kill.
printf '%s\n' "$*" >> "$DOCKER_LOG"
case "$1" in
    run)
        for word in "$@"; do
            case "$word" in *:/project) folder=${word%:/project} ;; esac
            command=$word
        done
        printf '%s\n' "$$" > "$DOCKER_LOG.pid"
        cd "$folder" && exec sh -c "$command"
        ;;
    kill) kill -9 "$(cat "$DOCKER_LOG.pid")" ;;
esac
