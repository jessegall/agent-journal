#!/bin/sh
# Answers Git's request for a login by asking the journal with the run's token; the login only passes through.
#   journal-git-credential get, with Git's request on its input (JOURNAL_TOKEN in the environment)
#   Prints nothing when the journal has no login for the agent, so Git goes on without one.
set -eu

main() {
    local origin request
    [ "${1:-}" = get ] || exit 0
    [ -n "${JOURNAL_TOKEN:-}" ] || exit 0
    origin=$(read_origin) || exit 0
    request=$(cat)
    request_login "$origin" "$request"
}

# The journal's address comes from a file the image writes, never from the agent's environment.
read_origin() {
    local file
    file=${JOURNAL_ORIGIN_FILE:-/etc/journal/origin}
    [ -s "$file" ] || return 1
    head -n 1 "$file"
}

# The bearer reaches curl on its standard input, so no process listing shows it; -q skips every .curlrc. Any answer
# but 200 leaves the output empty. Git's request names only the protocol and the host, so it may stand in the arguments.
request_login() {
    printf 'header = "Authorization: Bearer %s"\n' "$JOURNAL_TOKEN" | curl -q --config - --silent --fail \
        --max-time 20 --connect-timeout 10 --max-redirs 0 --request POST --data-binary "$2" \
        "$1/integrations/git/credentials" || true
}

main "$@"
