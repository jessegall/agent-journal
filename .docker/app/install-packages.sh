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
    COMPOSER_AUTH=$(printf '{"github-oauth":{"github.com":"%s"}}' "$key") composer install "$@"
}

main "$@"
