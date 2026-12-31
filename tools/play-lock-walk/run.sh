#!/bin/sh
# The test of the ways out of Play, headless, in a container with no way out, in the Chromium of one version of
# Playwright: sh tools/play-lock-walk/run.sh [<playwright version>], from the root of the project. It is walked in
# 1.66.0 (Chromium 160) and in 1.63.0 (Chromium 153, the lowest a browser may be). The PHP that writes door.json runs with the project's own PHP first.
set -eu

NET=play-lock-walk

main() {
    local here version=${1:-1.66.0} image modules
    image=mcr.microsoft.com/playwright:v$version-noble
    modules=packages/$version
    here=$(cd "$(dirname "$0")" && pwd)
    JOURNAL_WITHOUT_DATABASE=yes "${PHP:-php}" "$here/export.php"
    mkdir -p "$here/$modules"
    [ -d "$here/$modules/node_modules/playwright" ] || docker run --rm --memory 1g -v "$here:/walk" -w "/walk/$modules" \
        "$image" npm install --no-audit --no-fund --no-save --no-package-lock "playwright@$version"
    docker network inspect "$NET" > /dev/null 2>&1 || docker network create --internal "$NET" > /dev/null
    # The names under attack.test are answered by the walk's own DNS server, inside the container.
    docker run --rm --name "$NET" --network "$NET" --cpus 1 --memory 1g -e "NODE_PATH=/walk/$modules/node_modules" \
        -v "$here:/walk" -w /walk "$image" \
        sh -c 'echo "nameserver 127.0.0.1" > /etc/resolv.conf && exec node walk.js'
}

main "$@"
