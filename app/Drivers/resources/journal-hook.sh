#!/bin/sh
# Relays one hook of the agent's program to the journal and plays back its answer: what to print and the exit code.
#   journal-hook <hook protocol>   (the hook's JSON on standard input; JOURNAL_URL and JOURNAL_TOKEN set)
set -eu

# Under the drivers' own hook limit of 600 seconds: a driver that times its hook out runs the tool unsupervised.
RELAY_SECONDS=590

main() {
    local protocol payload refusal answer
    protocol=$1
    payload=$(cat)
    refusal=$(choose_failure_code "$payload")
    answer=$(relay_hook "$protocol" "$payload") || fail "the journal did not answer" "$refusal"
    play_answer "$answer" "$refusal"
}

# Drivers run a tool unless its hook ends 2; elsewhere 2 would block a stop, so other moments fail with 1.
choose_failure_code() {
    if printf '%s' "$1" | jq --exit-status '.hook_event_name == "PreToolUse"' > /dev/null 2>&1; then
        printf '2\n'
    else
        printf '1\n'
    fi
}

fail() {
    printf 'journal-hook: %s.\n' "$1" >&2
    exit "$2"
}

relay_hook() {
    printf '%s' "$2" | curl --silent --show-error --fail-with-body --max-time "$RELAY_SECONDS" \
        --header "Authorization: Bearer ${JOURNAL_TOKEN}" \
        --header "Content-Type: application/json" \
        --data-binary @- \
        "${JOURNAL_URL}/hooks/$1"
}

play_answer() {
    local stdout stderr code
    stdout=$(printf '%s' "$1" | jq --exit-status --join-output '.stdout') || fail "the journal's answer was unreadable" "$2"
    stderr=$(printf '%s' "$1" | jq --exit-status --join-output '.stderr') || fail "the journal's answer was unreadable" "$2"
    code=$(printf '%s' "$1" | jq --exit-status '.exitCode') || fail "the journal's answer was unreadable" "$2"
    printf '%s' "$stdout"
    printf '%s' "$stderr" >&2
    exit "$code"
}

main "$@"
