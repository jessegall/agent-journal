#!/bin/sh
# Takes over what you changed in an extension you develop: copies the package in, runs its migrations, writes the types
# of its pages and starts the parts of the journal that keep the code in memory again.
#   sh .docker/dev/extension.sh <package>, such as acme/box-labels, in the folder of the journal
set -eu

package=${1:-}

case "$package" in
    */*) ;;
    *)
        echo "Name the package, such as: sh .docker/dev/extension.sh acme/box-labels" >&2
        exit 2
        ;;
esac

cd "$(dirname "$0")/../.."

in_app() {
    docker compose exec app "$@"
}

# A package that Composer took from its repository is a Git clone, which you change in its place: another copy of it
# would throw away what you did not commit.
if [ -e "vendor/$package/.git" ]; then
    echo "== $package is a Git clone: nothing to copy"
else
    echo "== Copy $package"
    in_app composer reinstall "$package"
fi

echo "== Run the migrations"
in_app php artisan migrate --force

echo "== Write the types"
in_app npm run types:generate

echo "== Start again"
docker compose restart app queue vite
