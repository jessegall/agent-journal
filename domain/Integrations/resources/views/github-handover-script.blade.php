#!/bin/sh
# Hands the GitHub CLI's login on this computer to the journal at {!! $handoverAddress !!}, once, with the
# script's one-time code; the token goes through a pipe, never a command line, a variable or a file.
set -u

main() {
    require_github_cli
    login=$(signed_in_login) || exit 1
    require_terminal
    confirm_handover "$login" || exit 0
    hand_over
}

require_github_cli() {
    command -v gh >/dev/null 2>&1 && return 0
    echo "The GitHub CLI (gh) is not installed on this computer: install it from https://cli.github.com, sign in with gh auth login, then run the line again." >&2
    exit 1
}

signed_in_login() {
    gh api user --jq .login 2>/dev/null && return 0
    echo "The GitHub CLI is not signed in on this computer: run gh auth login, then run the line again." >&2
    return 1
}

# It asks before it connects, so it needs a terminal to ask in.
require_terminal() {
    { : >/dev/tty; } 2>/dev/null && return 0
    echo "Run this line in a terminal: it asks you before it connects the journal." >&2
    exit 1
}

confirm_handover() {
    reply=''
    printf 'Connect the journal to GitHub as %s? [y/N] ' "$1" >/dev/tty
    read -r reply </dev/tty
    [ "$reply" = y ] || [ "$reply" = Y ]
}

# Ensures the token travels only through the pipe into curl, which reads the field from its input.
hand_over() {
    gh auth token | tr -d '\n' | curl --silent --show-error --fail-with-body --max-time 20 --request POST \
        --header "Accept: application/json" --header "Authorization: Bearer {!! $code !!}" \
        --data-urlencode "token@-" "{!! $handoverAddress !!}"
    echo
}

main "$@"
