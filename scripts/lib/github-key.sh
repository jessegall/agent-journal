#!/bin/sh
# Shared by the scripts that download the journal's code: the GitHub key for private code. It goes from the journal to the
# program that downloads through a pipe or its environment, never through a command line, a log or a file.
#   . scripts/lib/cluster-journal.sh; . scripts/lib/github-key.sh

# The key of the GitHub account an owner of the journal in the current folder connected; fails without one, and for a text
# that is not one word of a key.
read_github_key() {
    local key
    key=$(run_limited "$APP_ANSWER_SECONDS" run_in_app php artisan journal:github-key) || return 1
    case $key in '' | *[!A-Za-z0-9_.-]*) return 1 ;; esac
    printf '%s\n' "$key"
}

# The key of GitHub's own command on this machine, for an install, which has no journal yet; fails when it is not signed in.
read_gh_key() {
    gh auth token 2> /dev/null
}

# The key for a repository; fails for one that is not on GitHub, so the key goes nowhere else.
read_repository_key() {
    case $1 in
        https://github.com/*) read_github_key ;;
        *) return 1 ;;
    esac
}

# The sign-in with the key, as curl reads it from its standard input with -K -.
print_curl_login() {
    printf 'user = "x-access-token:%s"\n' "$1"
}
