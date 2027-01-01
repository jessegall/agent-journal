#!/bin/sh
# A hostile design against a visitor's Play, headless, with no way out: sh tools/play-lock-walk/visitor.sh, for
# Chromium 160, Firefox and WebKit, or a version and the sections to walk. It ends with 0 when every check passed,
# and with 2 when FOCUS_DESIGNS names no file of more designs, by its full path.
set -eu

NET=play-visitor-walk
WALL=play-visitor-caddy

main() {
    local here root version=${1:-1.66.0} image modules caddy
    [ $# -eq 0 ] || shift
    image=mcr.microsoft.com/playwright:v$version-noble
    modules=packages/$version
    here=$(cd "$(dirname "$0")" && pwd)
    root=$(cd "$here/../.." && pwd)
    caddy=$(sed -n 's/^FROM \(caddy:[^ ]*\).*/\1/p' "$root/.docker/web/Dockerfile")
    install_playwright "$here" "$modules" "$image" "$version"
    docker network inspect "$NET" > /dev/null 2>&1 || docker network create --internal "$NET" > /dev/null
    start_caddy "$here" "$root" "$caddy"
    walk "$here" "$modules" "$image" "$@"
}

install_playwright() {
    mkdir -p "$1/$2"
    [ -d "$1/$2/node_modules/playwright" ] || docker run --rm --memory 1g -v "$1:/walk" -w "/walk/$2" \
        "$3" npm install --no-audit --no-fund --no-save --no-package-lock "playwright@$4"
}

start_caddy() {
    docker rm -f --volumes "$WALL" > /dev/null 2>&1 || true
    docker run -d --name "$WALL" --network "$NET" --memory 256m --cap-add NET_ADMIN \
        -e JOURNAL_ARTIFACT_VIEWER_PAGE=/web -e JOURNAL_ARTIFACT_VIEWER_SOCKET=127.0.0.1:47500 \
        -v "$2/.docker/web:/web:ro" -v "$1/visitor.Caddyfile:/etc/caddy/Caddyfile:ro" "$3" > /dev/null
    # A browser makes no WebRTC candidate without a default route; on the internal network this one leads nowhere.
    docker exec "$WALL" ip route add default dev eth0
}

# The walk shares the network of Caddy, and its own DNS answers the names under attack.test.
walk() {
    local status=0 here=$1 modules=$2 image=$3
    shift 3
    docker run --rm --name "$NET" --network "container:$WALL" --cpus 1 --memory 1536m \
        ${FOCUS_DESIGNS:+-v "$FOCUS_DESIGNS:/focus-designs.js:ro"} \
        -e "NODE_PATH=/walk/$modules/node_modules" -v "$here:/walk" -w /walk "$image" \
        sh -c 'echo "nameserver 127.0.0.1" > /etc/resolv.conf && exec node visitor.js "$@"' walk "$@" || status=$?
    [ "$status" != 1 ] || docker logs --tail 5 "$WALL" 2>&1
    docker rm -f --volumes "$WALL" > /dev/null
    return "$status"
}

main "$@"
