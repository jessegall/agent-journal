#!/bin/sh
# Installs the Composer packages. When that fails, it installs them once more with the GitHub key in the file, for a
# private package; the key reaches Composer through its environment alone.
#   sh install-packages.sh <key file> <options of composer install>
set -u

main() {
    local key
    key=$(cat "$1" 2> /dev/null)
    shift
    ! composer install "$@" || return 0
    if [ -z "$key" ]; then
        echo 'Is a package private? Connect GitHub in the journal, under Integrations, then try again.' >&2
        return 1
    fi
    COMPOSER_AUTH=$(printf '%s' "$key" | print_composer_login) composer install "$@"
}

# The key from standard input as the sign-in Composer reads from its environment.
print_composer_login() {
    php -r 'echo json_encode(["github-oauth" => ["github.com" => stream_get_contents(STDIN)]]);'
}

main "$@"
