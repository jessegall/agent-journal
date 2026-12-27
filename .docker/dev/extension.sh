#!/bin/sh
# Takes over what you changed in an extension you develop: copies the package in, runs its migrations, writes the types
# of its pages and starts the parts of the journal that keep the code in memory again.
#   sh .docker/dev/extension.sh <package>, such as acme/box-labels, in the folder of the journal
set -eu

main() {
    local package=${1:-}
    case "$package" in
        */*) ;;
        *)
            echo "Name the package, such as: sh .docker/dev/extension.sh acme/box-labels" >&2
            exit 2
            ;;
    esac

    cd "$(dirname "$0")/../.."
    copy_package "$package"

    echo "== Run the migrations"
    run_in_app php artisan migrate --force

    echo "== Write the types"
    run_in_app npm run types:generate

    echo "== Start again"
    docker compose restart app queue vite
}

# A package that Composer took from its repository is a Git clone, which you change in its place: another copy of it
# would throw away what you did not commit.
copy_package() {
    if [ -e "vendor/$1/.git" ]; then
        echo "== $1 is a Git clone: nothing to copy"
        return 0
    fi

    echo "== Copy $1"
    run_in_app composer reinstall "$1"
}

run_in_app() {
    docker compose exec app "$@"
}

main "$@"
