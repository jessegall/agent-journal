#!/bin/sh
# Reports the local GitHub CLI login and hands it over when the installation's owner chooses it in the browser.
set -eu

main() {
    local state origin
    cd "$1"
    . scripts/lib/settings.sh
    state=storage/installation/github-cli
    origin=$(read_setting APP_URL)
    is_loopback "$origin" || exit 0
    umask 077
    mkdir -p "$state"
    chmod 700 "$state"
    trap 'rm -f "$state/available" "$state/pid"' EXIT
    trap 'exit 0' HUP INT TERM
    printf '%s\n' "$$" > "$state/pid"
    while [ -r .env ]; do
        write_login_status
        fulfill_request || true
        sleep 5
    done
}

is_loopback() {
    case "$1" in
        http://localhost:[0-9]* | http://127.0.0.1:[0-9]*) ;;
        *) return 1 ;;
    esac
    case "${1##*:}" in '' | *[!0-9]*) return 1 ;; esac
}

write_login_status() {
    if command -v gh >/dev/null 2>&1 && gh auth status --hostname github.com >/dev/null 2>&1; then
        date +%s > "$state/available.next"
        mv "$state/available.next" "$state/available"
    else
        rm -f "$state/available"
    fi
}

fulfill_request() {
    local code
    [ -s "$state/requested" ] && [ -f "$state/available" ] || return 0
    mv "$state/requested" "$state/sending" || return 0
    read -r code < "$state/sending" || code=
    rm -f "$state/sending"
    [ "${#code}" -eq 43 ] || return 0
    case "$code" in *[!a-zA-Z0-9_-]*) return 0 ;; esac
    gh auth token --hostname github.com | curl -q --silent --fail --noproxy '*' --max-time 20 \
        --header 'Accept: application/json' --header @/dev/fd/3 --data-urlencode 'token@-' \
        "$origin/integrations/github/handover" >/dev/null 3<<CODE
Authorization: Bearer $code
CODE
}

main "$@"
