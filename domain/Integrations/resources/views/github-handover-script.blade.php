#!/bin/sh
# Sends the GitHub CLI's token on this machine to the journal at {!! $connectAddress !!}, once, with the
# script's one-time code; the token goes through a pipe, never a command line, a variable or a file.
set -u

main() {
    require_github_cli
    login=$(signed_in_login) || exit 1
    require_terminal
    confirm_connect "$login" || exit 0
    send_token || report_failure
    echo
}

require_github_cli() {
    command -v gh >/dev/null 2>&1 && return 0
    echo "The GitHub CLI (gh) is not installed on this machine: install it from https://cli.github.com, sign in with gh auth login, then run the line again." >&2
    exit 1
}

signed_in_login() {
    gh api user --jq .login 2>/dev/null && return 0
    echo "The GitHub CLI is not signed in on this machine: run gh auth login, then run the line again." >&2
    return 1
}

# It asks before it connects, so it needs a terminal to ask in.
require_terminal() {
    { : >/dev/tty; } 2>/dev/null && return 0
    echo "Run this line in a terminal: it asks you before it connects the journal." >&2
    exit 1
}

confirm_connect() {
    reply=''
    printf 'Connect the journal to GitHub as %s? [y/N] ' "$1" >/dev/tty
    read -r reply </dev/tty
    [ "$reply" = y ] || [ "$reply" = Y ]
}

# The token travels only through the pipe into curl and the one-time code only through descriptor 3, so neither shows
# in a command line; curl reads no config file (-q), goes through no proxy and prints no body of a refusal.
send_token() {
    gh auth token | tr -d '\n' | curl -q --silent --show-error --fail --noproxy '*' --max-time 20 --request POST \
        --header "Accept: application/json" --header @/dev/fd/3 \
        --data-urlencode "token@-" "{!! $connectAddress !!}" 3<<'CODE'
Authorization: Bearer {!! $code !!}
CODE
}

report_failure() {
    echo "GitHub is not connected: the journal did not take the sign-in. Make a new command in the journal and run that one." >&2
    exit 1
}

main "$@"
