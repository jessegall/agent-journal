#!/bin/sh
# Answers Git's request for a login by asking the journal at LOGIN_URL with the one-time token; the login only passes through.
#   credential.sh get, with Git's request on its input
set -eu

main() {
    [ "${1:-}" = get ] || exit 0
    request_login
}

# Git's request goes to the journal as it is; the journal answers with the username and password lines Git reads.
request_login() {
    curl --fail --silent --show-error --request POST \
        --header "Authorization: Bearer $LOGIN_TOKEN" --data-binary @- \
        "$LOGIN_URL"
}

main "$@"
