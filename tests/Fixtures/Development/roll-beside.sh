#!/bin/sh
# Takes one road of an update that starts a new container beside old ones, inside the test's own Docker.
set -eu

main() {
    local library old container
    cd "$HOME"
    for library in settings cluster-journal rolling-release development-release; do
        . "$JOURNAL_TEST_SOURCE/scripts/lib/$library.sh"
    done
    . "$JOURNAL_TEST_SOURCE/resources/terminal/lib/texts.sh"
    case $ROAD in
        service) roll_service tunnel docker compose ;;
        app)
            old=$(docker compose ps -q app)
            start_new_app 5 "$old"
            ;;
        development)
            old=old-1
            target=$HOME/target work=$HOME/work
            mkdir -p "$target/.docker/web" "$work"
            echo ':54700' > "$target/.docker/web/Caddyfile"
            start_development_app
            ;;
    esac
}

main "$@"
