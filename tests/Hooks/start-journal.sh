#!/bin/sh
# Starts a second journal on this machine for the trials of the hooks, from the commit a checkout stands at, or stops it
# with all it wrote. The journal beside it is never touched.
#   sh tests/Hooks/start-journal.sh <checkout> <folder for its files>
#   sh tests/Hooks/start-journal.sh stop <folder for its files>
set -eu

COMPOSE="$(cd "$(dirname "$0")" && pwd)/compose.yaml"

main() {
    if [ "$1" = stop ]; then
        stop_journal "$2"
        return
    fi
    stop_journal "$2"
    copy_checkout "$1" "$2"
    write_settings "$2"
    run_compose "$2" up --detach --wait postgres redis
    run_compose "$2" run --rm --no-deps app php artisan migrate --force --quiet
    run_compose "$2" up --detach --wait app
    run_compose "$2" up --detach hooks reverb queue background web
    run_compose "$2" ps
}

stop_journal() {
    [ -d "$1" ] || return 0
    HOOKS_SOURCE=$1 docker compose --file "$COMPOSE" down --volumes --remove-orphans --timeout 5 2> /dev/null || :
    case "$1" in */journal-hooks) rm -rf "$1" ;; esac
}

# The files of the commit, with the libraries of the checkout: copy_checkout <checkout> <folder>
copy_checkout() {
    git clone --quiet --shared "$1" "$2"
    cp -Rc "$1/vendor" "$2/vendor" 2> /dev/null || cp -R "$1/vendor" "$2/vendor"
    # The web server counts its busy threads only when it is told to.
    sed -i.bak "s|^\([[:space:]]*\)admin .*|&\\
\1metrics|" "$2/.docker/app/Caddyfile"
    mkdir -p "$2/bootstrap/cache" "$2/storage/framework/cache" "$2/storage/framework/sessions" \
        "$2/storage/framework/views" "$2/storage/logs"
}

write_settings() {
    sed -e "s|^APP_KEY=.*|APP_KEY=base64:$(head -c 32 /dev/urandom | base64)|" -e 's|^APP_ENV=.*|APP_ENV=production|' \
        -e 's|^APP_DEBUG=.*|APP_DEBUG=false|' -e 's|^DB_HOST=.*|DB_HOST=postgres|' -e 's|^DB_DATABASE=.*|DB_DATABASE=journal|' \
        -e 's|^DB_USERNAME=.*|DB_USERNAME=journal|' -e 's|^DB_PASSWORD=.*|DB_PASSWORD=|' -e 's|^REDIS_HOST=.*|REDIS_HOST=redis|' \
        -e 's|^REVERB_HOST=.*|REVERB_HOST=reverb|' -e 's|^\(REVERB_APP_[A-Z]*\)=.*|\1=hooks|' "$1/.env.example" > "$1/.env"
}

run_compose() {
    local folder=$1
    shift
    HOOKS_SOURCE=$folder docker compose --file "$COMPOSE" --env-file "$folder/.env" "$@"
}

main "$@"
