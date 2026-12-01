#!/bin/sh
# Relays one hook of the agent's program to the journal and plays back its answer: what to print and the exit code.
#   journal-hook <hook protocol>   (the hook's JSON on standard input; JOURNAL_URL and JOURNAL_TOKEN set)
set -eu

main() {
    local protocol answer
    protocol=$1
    answer=$(relay_hook "$protocol")
    play_answer "$answer"
}

relay_hook() {
    curl --silent --show-error --fail-with-body --max-time 600 \
        --header "Authorization: Bearer ${JOURNAL_TOKEN}" \
        --header "Content-Type: application/json" \
        --data-binary @- \
        "${JOURNAL_URL}/hooks/$1"
}

play_answer() {
    printf '%s' "$1" | jq --join-output '.stdout'
    printf '%s' "$1" | jq --join-output '.stderr' >&2
    exit "$(printf '%s' "$1" | jq '.exitCode')"
}

main "$@"
