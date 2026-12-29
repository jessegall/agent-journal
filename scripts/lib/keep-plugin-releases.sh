#!/bin/sh
# Runs in the app container of the installed release, before an update replaces it: copies the releases of plugins that
# stand in the container itself to the uploads volume, which the new containers share.
set -eu

main() {
    local kept=${1:-/app/storage/app/plugins/releases} volume=${2:-/srv/journal/uploads/plugin-releases} release name
    for release in "$kept"/*; do
        name=${release##*/}
        [ -d "$release" ] && [ "$name" != staging ] && [ ! -e "$volume/$name" ] || continue
        mkdir -p "$volume"
        rm -rf "$volume/.$name"
        cp -R "$release" "$volume/.$name"
        mv "$volume/.$name" "$volume/$name"
    done
}

main "$@"
